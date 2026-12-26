<?php

namespace App\Services\SanctumScan;

use App\Models\SanctumScanProtocolIdentifier;
use App\Support\SanctumScan\ProtocolIdentifierProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;

class ProtocolIdentifierService
{
    private const MAX_ALLOCATION_ATTEMPTS = 3;

    /**
     * Allocate exactly one durable identifier for a persisted allowlisted subject.
     *
     * Call this inside the same database transaction that creates the subject.
     * The unique subject constraint makes repeated calls idempotent and protects
     * against concurrent attempts to allocate the same subject.
     */
    public function issueFor(Model $subject, string $subjectType): SanctumScanProtocolIdentifier
    {
        $this->assertIssuanceEnabled();

        $definition = $this->subjectDefinition($subjectType);
        $subjectId = $this->assertSubject($subject, $definition);
        $connectionName = $subject->getConnectionName();
        $connection = DB::connection($connectionName);

        if ($connection->transactionLevel() < 1) {
            throw new LogicException(
                'Protocol identifiers must be allocated inside the subject creation transaction.'
            );
        }

        for ($attempt = 1; $attempt <= self::MAX_ALLOCATION_ATTEMPTS; $attempt++) {
            try {
                return $connection->transaction(function () use (
                    $connectionName,
                    $subjectType,
                    $subjectId,
                    $definition
                ): SanctumScanProtocolIdentifier {
                    $query = SanctumScanProtocolIdentifier::on($connectionName)
                        ->where('subject_type', $subjectType)
                        ->where('subject_id', $subjectId)
                        ->lockForUpdate();

                    $existing = $query->first();

                    if ($existing !== null) {
                        return $this->assertReusableMapping($existing, $definition);
                    }

                    $protocolId = ProtocolIdentifierProfile::format(
                        $definition['object_type'],
                        $this->generateUuidV4()
                    );

                    return SanctumScanProtocolIdentifier::on($connectionName)->create([
                        'protocol_id' => $protocolId,
                        'object_type' => $definition['object_type'],
                        'subject_type' => $subjectType,
                        'subject_id' => $subjectId,
                        'created_at' => now(),
                    ]);
                }, 1);
            } catch (QueryException $exception) {
                // Retry only database uniqueness violations. Connection, schema,
                // permission and other query failures must surface immediately.
                if (! $this->isUniqueConstraintViolation($exception)) {
                    throw $exception;
                }

                // A concurrent allocator may have won the subject uniqueness race.
                // Use a locking/current read so a committed mapping is visible even
                // under repeatable-read transaction isolation.
                $existing = SanctumScanProtocolIdentifier::on($connectionName)
                    ->where('subject_type', $subjectType)
                    ->where('subject_id', $subjectId)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $this->assertReusableMapping($existing, $definition);
                }

                // No mapping means the collision was likely on the random protocol
                // ID; generate a fresh UUID and retry within the bounded budget.
                if ($attempt === self::MAX_ALLOCATION_ATTEMPTS) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Protocol identifier allocation exhausted its retry budget.');
    }

    /**
     * Resolve only through the fixed subject allowlist; never infer a class name
     * from persisted data or fall back to a local integer ID.
     *
     * Retired mappings are excluded unless a historical reader opts in explicitly.
     */
    public function resolve(string $protocolId, bool $includeRetired = false): Model
    {
        $objectType = ProtocolIdentifierProfile::objectTypeFromIdentifier($protocolId);

        if ($objectType === null) {
            throw (new ModelNotFoundException())->setModel(
                SanctumScanProtocolIdentifier::class,
                [$protocolId]
            );
        }

        $record = SanctumScanProtocolIdentifier::query()
            ->where('protocol_id', $protocolId)
            ->firstOrFail();

        if ($record->object_type !== $objectType) {
            throw new LogicException('Stored protocol identifier type does not match its URN.');
        }

        if ($record->retired_at !== null && ! $includeRetired) {
            throw (new ModelNotFoundException())->setModel(
                SanctumScanProtocolIdentifier::class,
                [$protocolId]
            );
        }

        $definition = $this->subjectDefinition($record->subject_type);

        if ($definition['object_type'] !== $record->object_type) {
            throw new LogicException('Stored protocol identifier subject mapping has a type mismatch.');
        }

        $modelClass = $definition['model'];

        return $modelClass::query()->findOrFail($record->subject_id);
    }

    /**
     * Retire a mapping without deleting it or allowing its identifier to be reused.
     * Call inside the same transaction as the corresponding subject retirement.
     */
    public function retireFor(Model $subject, string $subjectType): SanctumScanProtocolIdentifier
    {
        $this->assertIssuanceEnabled();

        $definition = $this->subjectDefinition($subjectType);
        $subjectId = $this->assertSubject($subject, $definition);
        $connectionName = $subject->getConnectionName();
        $connection = DB::connection($connectionName);

        if ($connection->transactionLevel() < 1) {
            throw new LogicException(
                'Protocol identifiers must be retired inside the subject retirement transaction.'
            );
        }

        return $connection->transaction(function () use (
            $connectionName,
            $subjectType,
            $subjectId,
            $definition
        ): SanctumScanProtocolIdentifier {
            $record = SanctumScanProtocolIdentifier::on($connectionName)
                ->where('subject_type', $subjectType)
                ->where('subject_id', $subjectId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->object_type !== $definition['object_type']) {
                throw new LogicException('Protocol identifier subject mapping has a type mismatch.');
            }

            if ($record->retired_at === null) {
                $record->retired_at = now();
                $record->save();
            }

            return $record;
        }, 1);
    }

    protected function generateUuidV4(): string
    {
        return (string) Str::uuid();
    }

    private function assertIssuanceEnabled(): void
    {
        if (! config('protocol-identifiers.enabled', false)) {
            throw new LogicException(
                'Protocol identifier issuance is disabled pending acceptance of ADR 0024 and rollout approval.'
            );
        }
    }

    /**
     * @return array{object_type: string, model: class-string<Model>}
     */
    private function subjectDefinition(string $subjectType): array
    {
        $subjects = config('protocol-identifiers.subjects', []);
        $definition = is_array($subjects) && array_key_exists($subjectType, $subjects)
            ? $subjects[$subjectType]
            : null;

        if (! is_array($definition)
            || ! isset($definition['object_type'], $definition['model'])
            || ! is_string($definition['object_type'])
            || ! is_string($definition['model'])) {
            throw new RuntimeException('Protocol identifier subject type is not allowlisted.');
        }

        if (! in_array($definition['object_type'], ProtocolIdentifierProfile::OBJECT_TYPES, true)) {
            throw new RuntimeException('Configured protocol identifier object type is unsupported.');
        }

        if (! is_a($definition['model'], Model::class, true)) {
            throw new RuntimeException('Configured protocol identifier subject model is invalid.');
        }

        return $definition;
    }

    /**
     * @param array{object_type: string, model: class-string<Model>} $definition
     */
    private function assertSubject(Model $subject, array $definition): int
    {
        $expectedModel = $definition['model'];

        if (! $subject instanceof $expectedModel) {
            throw new \\InvalidArgumentException(
                'The supplied model does not match the configured protocol identifier subject type.'
            );
        }

        $key = $subject->getKey();
        $isPositiveIntegerKey = is_int($key)
            ? $key > 0
            : is_string($key)
                && preg_match('/\\A[1-9][0-9]*\\z/D', $key) === 1
                && filter_var($key, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;

        if (! $subject->exists || ! $isPositiveIntegerKey) {
            throw new \\InvalidArgumentException(
                'A persisted subject with a positive integer primary key is required.'
            );
        }

        return (int) $key;
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $errorInfo = $exception->errorInfo ?? [];
        $sqlState = (string) ($errorInfo[0] ?? $exception->getCode());
        $driverCode = isset($errorInfo[1]) ? (int) $errorInfo[1] : null;

        return $sqlState === '23505'
            || ($sqlState === '23000' && in_array($driverCode, [19, 1062], true))
            || ($sqlState === '23000'
                && str_contains(strtolower($exception->getMessage()), 'unique constraint'));
    }

    /**
     * @param array{object_type: string, model: class-string<Model>} $definition
     */
    private function assertReusableMapping(
        SanctumScanProtocolIdentifier $existing,
        array $definition
    ): SanctumScanProtocolIdentifier {
        if ($existing->object_type !== $definition['object_type']) {
            throw new LogicException('A subject already has a protocol identifier of another object type.');
        }

        if ($existing->retired_at !== null) {
            throw new LogicException('A retired protocol identifier cannot be reissued or reactivated.');
        }

        return $existing;
    }
}
