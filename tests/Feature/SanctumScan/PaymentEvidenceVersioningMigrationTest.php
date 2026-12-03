<?php

namespace Tests\Feature\SanctumScan;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class PaymentEvidenceVersioningMigrationTest extends TestCase
{
    private const TABLE = 'sanctum_scan_exchange_payment_evidence';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.prefix' => '',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
        });

        $this->runMigration('2026_11_13_150000_create_sanctum_scan_resources_table.php');

        DB::table('users')->insert(['id' => 1]);
        DB::table('merchants')->insert(['id' => 1]);
        DB::table('sanctum_scan_resources')->insert([
            'id' => 1,
            'merchant_id' => 1,
            'resource_type' => 'agricultural_batch',
            'display_name' => 'Versioning fixture batch',
            'category' => 'Produce',
            'status' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->runMigration('2026_11_13_160000_create_sanctum_scan_exchanges_table.php');
        $this->runMigration('2026_11_13_162000_create_sanctum_scan_exchange_payment_evidence_table.php');
    }

    public function test_versioning_migration_adds_the_composite_unique_key_and_rolls_back_with_one_evidence_version(): void
    {
        $this->runMigration('2026_11_16_130000_add_versioning_to_sanctum_scan_exchange_payment_evidence_table.php');

        $this->assertTrue(Schema::hasColumns(self::TABLE, ['version', 'supersedes_id']));

        $indexes = $this->indexes();

        $this->assertArrayHasKey('scan_payment_evidence_exchange_version_unique', $indexes);
        $this->assertArrayNotHasKey('sanctum_scan_exchange_payment_evidence_exchange_id_unique', $indexes);

        $exchangeId = $this->makeExchange();
        $evidenceId = $this->makeEvidence($exchangeId, 1, null, 'SINGLE-VERSION');

        (require base_path('database/migrations/2026_11_16_130000_add_versioning_to_sanctum_scan_exchange_payment_evidence_table.php'))->down();

        $this->assertFalse(Schema::hasColumn(self::TABLE, 'version'));
        $this->assertFalse(Schema::hasColumn(self::TABLE, 'supersedes_id'));

        $indexes = $this->indexes();

        $this->assertArrayHasKey('sanctum_scan_exchange_payment_evidence_exchange_id_unique', $indexes);
        $this->assertArrayNotHasKey('scan_payment_evidence_exchange_version_unique', $indexes);
        $this->assertSame('SINGLE-VERSION', DB::table(self::TABLE)->where('id', $evidenceId)->value('reference'));
    }

    public function test_rollback_refuses_multiple_immutable_versions_before_changing_the_schema(): void
    {
        $this->runMigration('2026_11_16_130000_add_versioning_to_sanctum_scan_exchange_payment_evidence_table.php');

        $exchangeId = $this->makeExchange();
        $firstEvidenceId = $this->makeEvidence($exchangeId, 1, null, 'VERSION-ONE');
        $this->makeEvidence($exchangeId, 2, $firstEvidenceId, 'VERSION-TWO');

        $exception = null;

        try {
            (require base_path('database/migrations/2026_11_16_130000_add_versioning_to_sanctum_scan_exchange_payment_evidence_table.php'))->down();
        } catch (LogicException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(LogicException::class, $exception);
        $this->assertStringContainsString("exchange [{$exchangeId}]", $exception->getMessage());
        $this->assertStringContainsString('No schema changes were applied', $exception->getMessage());

        // The preflight must run before dropping the self-reference or changing
        // either unique index, and must preserve every submitted evidence row.
        $this->assertTrue(Schema::hasColumns(self::TABLE, ['version', 'supersedes_id']));

        $indexes = $this->indexes();
        $this->assertArrayHasKey('scan_payment_evidence_exchange_version_unique', $indexes);
        $this->assertArrayNotHasKey('sanctum_scan_exchange_payment_evidence_exchange_id_unique', $indexes);
        $this->assertTrue($this->hasSupersedesForeignKey());

        $evidence = DB::table(self::TABLE)
            ->where('exchange_id', $exchangeId)
            ->orderBy('version')
            ->get(['version', 'reference', 'supersedes_id']);

        $this->assertSame([1, 2], $evidence->pluck('version')->map(fn ($version) => (int) $version)->all());
        $this->assertSame(['VERSION-ONE', 'VERSION-TWO'], $evidence->pluck('reference')->all());
        $this->assertSame($firstEvidenceId, (int) $evidence[1]->supersedes_id);
    }

    /**
     * @return array<string, mixed>
     */
    private function indexes(): array
    {
        return collect(DB::select("PRAGMA index_list('".self::TABLE."')"))
            ->keyBy('name')
            ->all();
    }

    private function hasSupersedesForeignKey(): bool
    {
        return collect(DB::select("PRAGMA foreign_key_list('".self::TABLE."')"))
            ->contains(fn (object $foreignKey): bool =>
                $foreignKey->table === self::TABLE && $foreignKey->from === 'supersedes_id'
            );
    }

    private function makeExchange(): int
    {
        return (int) DB::table('sanctum_scan_exchanges')->insertGetId([
            'merchant_id' => 1,
            'buyer_user_id' => 1,
            'resource_id' => 1,
            'resource_type' => 'agricultural_batch',
            'resource_name_snapshot' => 'Versioning fixture batch',
            'quantity' => '10.0000',
            'unit' => 'kg',
            'amount' => '2500.00000000',
            'currency' => 'KES',
            'status' => 'accepted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeEvidence(int $exchangeId, int $version, ?int $supersedesId, string $reference): int
    {
        return (int) DB::table(self::TABLE)->insertGetId([
            'exchange_id' => $exchangeId,
            'version' => $version,
            'supersedes_id' => $supersedesId,
            'rail' => 'manual',
            'reference' => $reference,
            'amount' => '2500.00000000',
            'currency' => 'KES',
            'verification_status' => 'unverified',
            'submitted_by_guard' => 'api',
            'submitted_by_id' => 1,
            'submitted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function runMigration(string $file): void
    {
        (require base_path('database/migrations/'.$file))->up();
    }
}
