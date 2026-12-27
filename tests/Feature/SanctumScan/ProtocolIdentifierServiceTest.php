<?php

namespace Tests\Feature\SanctumScan;

use App\Models\Merchants\Merchant;
use App\Models\SanctumScanProtocolIdentifier;
use App\Models\SanctumScanResource;
use App\Models\User;
use App\Services\SanctumScan\ProtocolIdentifierService;
use App\Support\SanctumScan\ProtocolIdentifierProfile;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class ProtocolIdentifierServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('sanctum_scan_resources', function (Blueprint $table): void {
            $table->id();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
        });

        Schema::create('merchants', function (Blueprint $table): void {
            $table->id();
        });

        $migration = require database_path(
            'migrations/2026_12_02_193000_create_sanctum_scan_protocol_identifiers_table.php'
        );
        $migration->up();

        Config::set('protocol-identifiers.enabled', true);
    }

    public function test_identifier_format_is_a_canonical_type_qualified_uuid_v4_urn(): void
    {
        $identifier = ProtocolIdentifierProfile::format(
            'resource',
            '550e8400-e29b-41d4-a716-446655440000'
        );

        $this->assertSame(
            'urn:sanctum-scan:resource:550e8400-e29b-41d4-a716-446655440000',
            $identifier
        );
        $this->assertTrue(ProtocolIdentifierProfile::isValid($identifier));
        $this->assertFalse(ProtocolIdentifierProfile::isValid(
            'urn:sanctum-scan:resource:550e8400-e29b-11d4-a716-446655440000'
        ));
        $this->assertFalse(ProtocolIdentifierProfile::isValid(
            'urn:sanctum-scan:unknown:550e8400-e29b-41d4-a716-446655440000'
        ));
        $this->assertFalse(ProtocolIdentifierProfile::isValid(strtoupper($identifier)));
    }

    public function test_identifier_issuance_is_disabled_by_default_until_the_rollout_gate_is_enabled(): void
    {
        Config::set('protocol-identifiers.enabled', false);

        $resource = $this->resource(1);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('issuance is disabled');

        (new ProtocolIdentifierService())->issueFor($resource, 'economic_resource');
    }

    public function test_identifier_allocation_is_idempotent_and_requires_the_subject_transaction(): void
    {
        $resource = $this->resource(1);
        $service = new ProtocolIdentifierService();

        try {
            $service->issueFor($resource, 'economic_resource');
            $this->fail('Allocation outside a subject transaction must be rejected.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('same database transaction', $exception->getMessage());
        }

        $first = DB::transaction(
            fn () => $service->issueFor($resource, 'economic_resource')
        );
        $second = DB::transaction(
            fn () => $service->issueFor($resource, 'economic_resource')
        );

        $this->assertSame($first->protocol_id, $second->protocol_id);
        $this->assertSame('resource', $first->object_type);
        $this->assertDatabaseCount('sanctum_scan_protocol_identifiers', 1);
    }

    public function test_subject_primary_key_must_be_a_positive_integer(): void
    {
        $service = new ProtocolIdentifierService();

        foreach (['1.5', '1e2', 0, -1] as $invalidKey) {
            $resource = new SanctumScanResource();
            $resource->exists = true;
            $resource->setAttribute($resource->getKeyName(), $invalidKey);

            try {
                $service->issueFor($resource, 'economic_resource');
                $this->fail('A non-positive or non-integer subject key must be rejected.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString(
                    'positive integer primary key',
                    $exception->getMessage()
                );
            }
        }
    }

    public function test_user_and_merchant_accounts_with_the_same_local_id_receive_distinct_participant_ids(): void
    {
        DB::table('users')->insert(['id' => 7]);
        DB::table('merchants')->insert(['id' => 7]);

        $user = User::query()->findOrFail(7);
        $merchant = Merchant::query()->findOrFail(7);
        $service = new ProtocolIdentifierService();

        $userIdentifier = DB::transaction(
            fn () => $service->issueFor($user, 'user_account')
        );
        $merchantIdentifier = DB::transaction(
            fn () => $service->issueFor($merchant, 'merchant_account')
        );

        $this->assertSame('participant', $userIdentifier->object_type);
        $this->assertSame('participant', $merchantIdentifier->object_type);
        $this->assertNotSame($userIdentifier->protocol_id, $merchantIdentifier->protocol_id);
        $this->assertNotSame($userIdentifier->subject_type, $merchantIdentifier->subject_type);
        $this->assertDatabaseCount('sanctum_scan_protocol_identifiers', 2);
    }

    public function test_resolver_uses_the_allowlist_and_retired_mappings_fail_closed_by_default(): void
    {
        $resource = $this->resource(1);
        $service = new ProtocolIdentifierService();

        $identifier = DB::transaction(
            fn () => $service->issueFor($resource, 'economic_resource')
        );

        $resolved = $service->resolve($identifier->protocol_id);
        $this->assertInstanceOf(SanctumScanResource::class, $resolved);
        $this->assertSame(1, $resolved->getKey());

        DB::transaction(
            fn () => $service->retireFor($resource, 'economic_resource')
        );

        $this->expectException(ModelNotFoundException::class);
        $service->resolve($identifier->protocol_id);
    }

    public function test_retired_mapping_is_retained_for_explicit_historical_resolution_and_cannot_be_reissued(): void
    {
        $resource = $this->resource(1);
        $service = new ProtocolIdentifierService();

        $identifier = DB::transaction(
            fn () => $service->issueFor($resource, 'economic_resource')
        );

        DB::transaction(
            fn () => $service->retireFor($resource, 'economic_resource')
        );

        $historicalSubject = $service->resolve($identifier->protocol_id, true);
        $this->assertInstanceOf(SanctumScanResource::class, $historicalSubject);

        try {
            DB::transaction(
                fn () => $service->issueFor($resource, 'economic_resource')
            );
            $this->fail('A retired identifier must never be reissued.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('cannot be reissued', $exception->getMessage());
        }

        $this->assertDatabaseCount('sanctum_scan_protocol_identifiers', 1);
    }

    public function test_subject_type_cannot_be_reused_for_a_different_model_class(): void
    {
        $resource = $this->resource(1);

        $this->expectException(\InvalidArgumentException::class);

        DB::transaction(
            fn () => (new ProtocolIdentifierService())->issueFor($resource, 'user_account')
        );
    }

    public function test_duplicate_random_identifier_collision_is_retried_without_reusing_an_id(): void
    {
        $firstResource = $this->resource(1);
        $secondResource = $this->resource(2);
        $firstUuid = '550e8400-e29b-41d4-a716-446655440000';
        $secondUuid = '550e8400-e29b-41d4-a716-446655440001';

        $firstService = new class($firstUuid) extends ProtocolIdentifierService {
            public function __construct(private string $uuid)
            {
            }

            protected function generateUuidV4(): string
            {
                return $this->uuid;
            }
        };

        DB::transaction(
            fn () => $firstService->issueFor($firstResource, 'economic_resource')
        );

        $retryService = new class([$firstUuid, $secondUuid]) extends ProtocolIdentifierService {
            public function __construct(private array $uuids)
            {
            }

            protected function generateUuidV4(): string
            {
                return array_shift($this->uuids);
            }
        };

        $second = DB::transaction(
            fn () => $retryService->issueFor($secondResource, 'economic_resource')
        );

        $this->assertSame(
            'urn:sanctum-scan:resource:' . $secondUuid,
            $second->protocol_id
        );
        $this->assertDatabaseCount('sanctum_scan_protocol_identifiers', 2);
    }

    public function test_registry_model_rejects_fractional_subject_ids_and_initially_retired_mappings(): void
    {
        $valid = [
            'protocol_id' => 'urn:sanctum-scan:resource:550e8400-e29b-41d4-a716-446655440000',
            'object_type' => 'resource',
            'subject_type' => 'economic_resource',
            'created_at' => now(),
        ];

        foreach (['1.5', '1e2', '0', '-1', 0, -1] as $invalidSubjectId) {
            try {
                SanctumScanProtocolIdentifier::create($valid + [
                    'protocol_id' => 'urn:sanctum-scan:resource:550e8400-e29b-41d4-a716-446655440001',
                    'subject_id' => $invalidSubjectId,
                ]);
                $this->fail('Registry model must reject non-positive integer subject IDs.');
            } catch (LogicException $exception) {
                $this->assertStringContainsString('positive integers', $exception->getMessage());
            }
        }

        try {
            SanctumScanProtocolIdentifier::create($valid + [
                'subject_id' => 1,
                'retired_at' => now(),
            ]);
            $this->fail('A registry mapping must be created active, then retired through the lifecycle.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('created active', $exception->getMessage());
        }

        $this->assertDatabaseCount('sanctum_scan_protocol_identifiers', 0);
    }

    public function test_protocol_identifier_identity_fields_cannot_be_updated_or_deleted(): void
    {
        $resource = $this->resource(1);
        $service = new ProtocolIdentifierService();

        $identifier = DB::transaction(
            fn () => $service->issueFor($resource, 'economic_resource')
        );

        try {
            $identifier->protocol_id = 'urn:sanctum-scan:resource:550e8400-e29b-41d4-a716-446655440001';
            $identifier->save();
            $this->fail('Protocol identifier identity fields must be immutable.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        try {
            SanctumScanProtocolIdentifier::query()->firstOrFail()->delete();
            $this->fail('Protocol identifier registry records must not be deleted.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('cannot be deleted', $exception->getMessage());
        }
    }

    public function test_registry_migration_refuses_to_drop_existing_mappings_before_ddl(): void
    {
        DB::table('sanctum_scan_protocol_identifiers')->insert([
            'protocol_id' => 'urn:sanctum-scan:resource:550e8400-e29b-41d4-a716-446655440000',
            'object_type' => 'resource',
            'subject_type' => 'economic_resource',
            'subject_id' => 1,
            'created_at' => now(),
            'retired_at' => null,
        ]);

        $migration = require database_path(
            'migrations/2026_12_02_193000_create_sanctum_scan_protocol_identifiers_table.php'
        );

        try {
            $migration->down();
            $this->fail('A populated protocol identifier registry must not be dropped.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('while mappings exist', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasTable('sanctum_scan_protocol_identifiers'));
        $this->assertDatabaseCount('sanctum_scan_protocol_identifiers', 1);
    }

    public function test_registry_migration_can_be_rolled_back_when_no_mappings_exist(): void
    {
        $migration = require database_path(
            'migrations/2026_12_02_193000_create_sanctum_scan_protocol_identifiers_table.php'
        );

        $migration->down();

        $this->assertFalse(Schema::hasTable('sanctum_scan_protocol_identifiers'));
    }

    private function resource(int $id): SanctumScanResource
    {
        DB::table('sanctum_scan_resources')->insert(['id' => $id]);

        return SanctumScanResource::query()->findOrFail($id);
    }
}
