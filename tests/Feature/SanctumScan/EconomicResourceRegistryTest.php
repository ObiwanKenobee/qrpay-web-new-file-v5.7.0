<?php

namespace Tests\Feature\SanctumScan;

use App\Http\Middleware\Admin\SystemMaintenance;
use App\Http\Middleware\Admin\SystemMaintenanceApi;
use App\Http\Middleware\KycApi;
use App\Models\Merchants\Merchant;
use App\Models\SanctumScanProvenanceEvent;
use App\Models\SanctumScanReference;
use App\Models\SanctumScanResource;
use App\Services\SanctumScan\ResourceRegistrationManager;
use App\Services\SanctumScan\ScanReferenceIssuer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EconomicResourceRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.prefix' => '',
        ]);
        DB::purge('sqlite');

        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->string('firstname')->default('Merchant');
            $table->string('lastname')->nullable();
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password');
            $table->string('business_name')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('email_verified')->default(true);
            $table->boolean('sms_verified')->default(true);
            $table->boolean('two_factor_status')->default(false);
            $table->boolean('two_factor_verified')->default(true);
            $table->unsignedTinyInteger('kyc_verified')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        $referenceMigration = require base_path('database/migrations/2026_11_13_130000_create_sanctum_scan_references_table.php');
        $referenceMigration->up();
        $auditMigration = require base_path('database/migrations/2026_11_13_140000_add_audit_fields_to_sanctum_scan_references_table.php');
        $auditMigration->up();
        $resourceMigration = require base_path('database/migrations/2026_11_13_150000_create_sanctum_scan_resources_table.php');
        $resourceMigration->up();
        $eventMigration = require base_path('database/migrations/2026_11_13_151000_create_sanctum_scan_provenance_events_table.php');
        $eventMigration->up();

        $this->withoutMiddleware([
            SystemMaintenance::class,
            SystemMaintenanceApi::class,
            KycApi::class,
        ]);
    }

    private function makeMerchant(string $username, string $businessName): Merchant
    {
        return Merchant::query()->create([
            'firstname' => 'Test',
            'lastname' => 'Merchant',
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('not-a-real-password'),
            'business_name' => $businessName,
            'status' => true,
            'email_verified' => true,
            'sms_verified' => true,
            'two_factor_status' => false,
            'two_factor_verified' => true,
            'kyc_verified' => 1,
        ]);
    }

    public function test_merchant_can_publish_an_agricultural_batch_and_render_its_scan_page(): void
    {
        $merchant = $this->makeMerchant('rongai-produce', 'Rongai Produce Collective');

        $response = $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources', [
                'resource_type' => 'agricultural_batch',
                'display_name' => 'Shangi potato batch',
                'description' => 'Freshly harvested potatoes prepared for local trade.',
                'category' => 'Potatoes',
                'reference_code' => 'RNG-SHG-2026-004',
                'variety' => 'Shangi',
                'origin_label' => 'Rongai, Nakuru County',
                'occurred_on' => '2026-11-10',
                'quantity' => 250,
                'unit' => 'kg',
                // These untrusted fields must never override server-derived provenance.
                'merchant_id' => 999999,
                'recorded_by_guard' => 'admin',
                'recorded_by_id' => 999999,
                'verification_status' => 'institutionally_verified',
                'occurred_at' => '2026-11-10 12:00:00',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'agricultural_batch')
            ->assertJsonPath('data.display_name', 'Shangi potato batch')
            ->assertJsonPath('data.provenance_status', 'merchant_declared');

        $scanUrl = $response->json('data.scan_url');
        $this->assertIsString($scanUrl);
        $this->assertStringContainsString('/scan/snc_', $scanUrl);

        $qrDataUri = $response->json('data.qr_image_data_uri');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrDataUri);

        $resource = SanctumScanResource::query()->firstOrFail();
        $this->assertSame($merchant->getKey(), $resource->merchant_id);
        $this->assertSame('published', $resource->status);
        $this->assertSame('250.0000', $resource->quantity);

        $events = SanctumScanProvenanceEvent::query()
            ->where('resource_id', $resource->getKey())
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $events);
        $this->assertSame('merchant_declared', $events[0]->verification_status);
        $this->assertSame('origin_declared', $events[1]->event_type);
        $this->assertSame('Rongai, Nakuru County', $events[1]->location_label);

        // The harvest date is a resource declaration, not an event occurrence timestamp.
        $this->assertSame('2026-11-10', $resource->occurred_on?->toDateString());

        foreach ($events as $event) {
            $this->assertSame('merchant_api', $event->recorded_by_guard);
            $this->assertSame($merchant->getKey(), $event->recorded_by_id);
            $this->assertSame('merchant_declared', $event->verification_status);
            $this->assertNull($event->occurred_at);
            $this->assertNotNull($event->created_at);
        }

        $page = $this->get($scanUrl);
        $page->assertOk()
            ->assertSee('Shangi potato batch')
            ->assertSee('Rongai, Nakuru County')
            ->assertSee('Shangi')
            ->assertSee('Merchant-declared information')
            ->assertSee('not independently verified');

        $page->assertSee('Declared quantity');
        $this->assertStringContainsString('250.0000 kg', $page->getContent());
        $this->assertStringNotContainsString('rongai-produce@example.test', $page->getContent());

        $reference = SanctumScanReference::query()->firstOrFail();
        $api = $this->getJson('/api/sanctum/v1/scan/'.$this->referenceFromUrl($scanUrl));

        $api->assertOk()
            ->assertJsonPath('data.resource.type', 'agricultural_batch')
            ->assertJsonPath('data.resource.details.variety', 'Shangi')
            ->assertJsonPath('data.resource.details.origin', 'Rongai, Nakuru County')
            ->assertJsonPath('data.resource.details.quantity', '250.0000')
            ->assertJsonPath('data.resource.details.unit', 'kg')
            ->assertJsonPath('data.resource.provenance.status', 'merchant_declared')
            ->assertJsonMissingPath('data.resource.id')
            ->assertJsonMissingPath('data.resource.resource_id')
            ->assertJsonMissingPath('data.resource.merchant_id')
            ->assertJsonMissingPath('data.resource.reference_hash');

        $this->assertStringNotContainsString($this->referenceFromUrl($scanUrl), $api->getContent());
        $this->assertStringNotContainsString($reference->reference_hash, $api->getContent());
        $this->assertSame(hash('sha256', $this->referenceFromUrl($scanUrl)), $reference->reference_hash);
    }

    public function test_merchant_can_register_a_product_without_agricultural_batch_fields(): void
    {
        $merchant = $this->makeMerchant('mosop-supplies', 'Mosop Farm Supplies');

        $response = $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources', [
                'resource_type' => 'product',
                'display_name' => 'Organic compost',
                'description' => 'Compost for smallholder farms.',
                'category' => 'Farm inputs',
                'reference_code' => 'COMPOST-01',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'product');

        $this->get($response->json('data.scan_url'))
            ->assertOk()
            ->assertSee('Organic compost')
            ->assertSee('Mosop Farm Supplies');
    }

    public function test_agricultural_batch_requires_a_variety(): void
    {
        $merchant = $this->makeMerchant('batch-validation', 'Batch Validation Farm');

        $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources', [
                'resource_type' => 'agricultural_batch',
                'display_name' => 'Unspecified batch',
                'category' => 'Potatoes',
            ])
            ->assertUnprocessable();
    }

    public function test_resource_listing_is_scoped_to_the_authenticated_merchant(): void
    {
        $owner = $this->makeMerchant('resource-owner', 'Owner Farm');
        $other = $this->makeMerchant('resource-other', 'Other Farm');

        SanctumScanResource::create([
            'merchant_id' => $owner->getKey(),
            'resource_type' => 'product',
            'display_name' => 'Owner product',
            'category' => 'Produce',
            'status' => 'published',
        ]);
        SanctumScanResource::create([
            'merchant_id' => $other->getKey(),
            'resource_type' => 'product',
            'display_name' => 'Other product',
            'category' => 'Produce',
            'status' => 'published',
        ]);

        $this->actingAs($owner, 'merchant_api')
            ->getJson('/merchant-api/merchant/sanctum/resources')
            ->assertOk()
            ->assertJsonCount(1, 'data.resources')
            ->assertJsonPath('data.resources.0.display_name', 'Owner product');
    }

    public function test_rotating_a_scan_reference_revokes_the_old_qr(): void
    {
        $merchant = $this->makeMerchant('rotation-farm', 'Rotation Farm');

        $created = $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources', [
                'resource_type' => 'product',
                'display_name' => 'Maize flour',
                'category' => 'Food',
                'expires_in_days' => 30,
            ])
            ->assertCreated();

        $resourceId = $created->json('data.id');
        $oldUrl = $created->json('data.scan_url');
        $this->assertSame(30, SanctumScanResource::findOrFail($resourceId)->scan_expires_in_days);

        $rotated = $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources/'.$resourceId.'/scan-reference')
            ->assertCreated();

        $this->assertNotSame($oldUrl, $rotated->json('data.scan_url'));
        $latestReference = SanctumScanReference::query()->latest('id')->firstOrFail();
        $this->assertTrue($latestReference->expires_at->greaterThan(now()->addDays(29)));
        $this->get($oldUrl)->assertNotFound();
        $this->get($rotated->json('data.scan_url'))->assertOk()->assertSee('Maize flour');
    }

    public function test_archiving_a_resource_revokes_its_public_scan_reference(): void
    {
        $merchant = $this->makeMerchant('archive-farm', 'Archive Farm');

        $created = $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources', [
                'resource_type' => 'product',
                'display_name' => 'Archived beans',
                'category' => 'Produce',
            ])
            ->assertCreated();

        $resourceId = $created->json('data.id');
        $scanUrl = $created->json('data.scan_url');

        $this->actingAs($merchant, 'merchant_api')
            ->deleteJson('/merchant-api/merchant/sanctum/resources/'.$resourceId)
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');

        $this->get($scanUrl)->assertNotFound();
        $this->assertSame('archived', SanctumScanResource::findOrFail($resourceId)->status);

        $archiveEvent = SanctumScanProvenanceEvent::query()
            ->where('resource_id', $resourceId)
            ->where('event_type', 'resource_archived')
            ->firstOrFail();

        $this->assertSame('merchant_api', $archiveEvent->recorded_by_guard);
        $this->assertSame($merchant->getKey(), $archiveEvent->recorded_by_id);
        $this->assertSame('merchant_declared', $archiveEvent->verification_status);
        $this->assertNull($archiveEvent->occurred_at);
        $this->assertNotNull($archiveEvent->created_at);
    }

    public function test_reference_code_must_be_unique_for_the_same_merchant_and_resource_type(): void
    {
        $merchant = $this->makeMerchant('unique-code-farm', 'Unique Code Farm');
        $payload = [
            'resource_type' => 'product',
            'display_name' => 'First product',
            'category' => 'Produce',
            'reference_code' => 'UNIQUE-001',
        ];

        $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources', $payload)
            ->assertCreated();

        $payload['display_name'] = 'Duplicate product';

        $this->actingAs($merchant, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources', $payload)
            ->assertUnprocessable();

        $this->assertSame(1, SanctumScanResource::query()->count());
    }

    public function test_merchant_cannot_rotate_or_archive_another_merchants_resource(): void
    {
        $owner = $this->makeMerchant('resource-owner-security', 'Resource Owner');
        $other = $this->makeMerchant('resource-other-security', 'Other Resource Owner');

        $resource = SanctumScanResource::create([
            'merchant_id' => $other->getKey(),
            'resource_type' => 'product',
            'display_name' => 'Other merchant product',
            'category' => 'Produce',
            'status' => 'published',
        ]);

        $this->actingAs($owner, 'merchant_api')
            ->postJson('/merchant-api/merchant/sanctum/resources/'.$resource->getKey().'/scan-reference')
            ->assertNotFound();

        $this->actingAs($owner, 'merchant_api')
            ->deleteJson('/merchant-api/merchant/sanctum/resources/'.$resource->getKey())
            ->assertNotFound();

        $this->assertSame('published', $resource->fresh()->status);
    }

    public function test_provenance_events_are_ordered_by_record_time_then_id(): void
    {
        $merchant = $this->makeMerchant('timeline-farm', 'Timeline Farm');
        $resource = SanctumScanResource::create([
            'merchant_id' => $merchant->getKey(),
            'resource_type' => 'product',
            'display_name' => 'Timeline product',
            'category' => 'Produce',
            'status' => 'published',
        ]);

        $recordedAt = '2026-12-02 09:00:00';

        SanctumScanProvenanceEvent::create([
            'resource_id' => $resource->getKey(),
            'event_type' => 'resource_archived',
            'statement' => 'First event sharing the same record timestamp.',
            'verification_status' => 'merchant_declared',
            'recorded_by_guard' => 'merchant_api',
            'recorded_by_id' => $merchant->getKey(),
            'created_at' => $recordedAt,
        ]);

        SanctumScanProvenanceEvent::create([
            'resource_id' => $resource->getKey(),
            'event_type' => 'resource_registered',
            'statement' => 'Second event sharing the same record timestamp.',
            'verification_status' => 'merchant_declared',
            'recorded_by_guard' => 'merchant_api',
            'recorded_by_id' => $merchant->getKey(),
            'created_at' => $recordedAt,
        ]);

        $events = $resource->provenanceEvents;

        $this->assertCount(2, $events);
        $this->assertSame(
            $events->pluck('id')->sort()->values()->all(),
            $events->pluck('id')->values()->all()
        );
    }

    public function test_unauthenticated_merchant_cannot_create_an_economic_resource(): void
    {
        $this->postJson('/merchant-api/merchant/sanctum/resources', [
            'resource_type' => 'product',
            'display_name' => 'No owner',
            'category' => 'Produce',
        ])->assertUnauthorized();
    }


    public function test_resource_claim_readiness_audit_is_read_only_and_reports_legacy_gaps(): void
    {
        $merchant = $this->makeMerchant('claim-audit-owner', 'Claim Audit Farm');

        $complete = SanctumScanResource::create([
            'merchant_id' => $merchant->getKey(),
            'resource_type' => 'agricultural_batch',
            'display_name' => 'Audited batch',
            'category' => 'Produce',
            'origin_label' => 'Rongai, Nakuru County',
            'occurred_on' => '2026-11-20',
            'quantity' => 250,
            'unit' => 'kg',
            'status' => 'published',
        ]);

        SanctumScanProvenanceEvent::create([
            'resource_id' => $complete->getKey(),
            'event_type' => 'resource_registered',
            'statement' => 'The resource was registered.',
            'verification_status' => 'merchant_declared',
            'recorded_by_guard' => 'merchant_api',
            'recorded_by_id' => $merchant->getKey(),
            'created_at' => now(),
        ]);

        SanctumScanProvenanceEvent::create([
            'resource_id' => $complete->getKey(),
            'event_type' => 'origin_declared',
            'statement' => 'The merchant declared the resource origin.',
            'location_label' => 'Rongai, Nakuru County',
            'verification_status' => 'merchant_declared',
            'recorded_by_guard' => 'merchant_api',
            'recorded_by_id' => $merchant->getKey(),
            'created_at' => now(),
        ]);

        $partial = SanctumScanResource::create([
            'merchant_id' => $merchant->getKey(),
            'resource_type' => 'agricultural_batch',
            'display_name' => 'Partial batch',
            'category' => 'Produce',
            'origin_label' => 'Earlier origin label',
            'quantity' => 25,
            'unit' => null,
            'status' => 'published',
        ]);

        SanctumScanProvenanceEvent::create([
            'resource_id' => $partial->getKey(),
            'event_type' => 'origin_declared',
            'statement' => 'An earlier origin was declared.',
            'location_label' => 'Different historical label',
            'verification_status' => 'merchant_declared',
            'recorded_by_guard' => 'merchant_api',
            'recorded_by_id' => $merchant->getKey(),
            'created_at' => now(),
        ]);

        $exitCode = Artisan::call('sanctum-scan:audit-resource-claims', [
            '--chunk' => 1,
            '--json' => true,
        ]);
        $output = Artisan::output();
        $report = json_decode($output, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('read_only', $report['mode']);
        $this->assertSame(2, $report['counts']['resources_scanned']);
        $this->assertSame(2, $report['counts']['resources_with_origin_value']);
        $this->assertSame(1, $report['counts']['origin_with_exact_legacy_declaration_event_candidate']);
        $this->assertSame(1, $report['counts']['origin_candidate_with_owner_actor_match']);
        $this->assertSame(1, $report['counts']['resources_with_harvest_date_value']);
        $this->assertSame(1, $report['counts']['harvest_date_without_typed_claim_binding']);
        $this->assertSame(2, $report['counts']['resources_with_quantity_value']);
        $this->assertSame(1, $report['counts']['resources_with_quantity_unit']);
        $this->assertSame(1, $report['counts']['resources_with_complete_quantity_pair']);
        $this->assertSame(1, $report['counts']['resources_with_partial_quantity_pair']);
        $this->assertSame(1, $report['counts']['complete_quantity_without_typed_claim_binding']);
        $this->assertStringNotContainsString('Rongai, Nakuru County', $output);
        $this->assertStringNotContainsString('Earlier origin label', $output);
        $this->assertArrayNotHasKey('recorded_by_id', $report['counts']);

        // The command must not mutate the resource or its existing event history.
        $this->assertSame(2, SanctumScanResource::query()->count());
        $this->assertSame(3, SanctumScanProvenanceEvent::query()->count());
        $this->assertSame('Rongai, Nakuru County', $complete->fresh()->origin_label);
        $this->assertNull($partial->fresh()->unit);
    }

    public function test_resource_claim_readiness_audit_rejects_invalid_chunk_sizes(): void
    {
        $exitCode = Artisan::call('sanctum-scan:audit-resource-claims', [
            '--chunk' => 0,
            '--json' => true,
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('between 1 and 5000', Artisan::output());
    }

    private function referenceFromUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $marker = '/scan/';

        $this->assertIsString($path);
        $this->assertStringContainsString($marker, $path);

        return substr($path, strpos($path, $marker) + strlen($marker));
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('sanctum_scan_provenance_events');
        Schema::dropIfExists('sanctum_scan_resources');
        Schema::dropIfExists('sanctum_scan_references');
        Schema::dropIfExists('merchants');
        DB::purge('sqlite');

        parent::tearDown();
    }
}
