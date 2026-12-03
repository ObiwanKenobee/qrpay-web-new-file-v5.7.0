<?php

namespace App\Console\Commands;

use App\Models\SanctumScanProvenanceEvent;
use App\Models\SanctumScanResource;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use JsonException;

class AuditSanctumScanResourceClaims extends Command
{
    private const MAX_CHUNK_SIZE = 5000;

    protected $signature = 'sanctum-scan:audit-resource-claims
                            {--chunk=500 : Number of resource rows to inspect per batch (1-5000)}
                            {--json : Emit machine-readable aggregate output}';

    protected $description = 'Audit resource claim provenance readiness without changing stored records';

    public function handle(): int
    {
        $chunkSize = filter_var($this->option('chunk'), FILTER_VALIDATE_INT);

        if ($chunkSize === false || $chunkSize < 1 || $chunkSize > self::MAX_CHUNK_SIZE) {
            $this->error('The chunk size must be an integer between 1 and 5000.');

            return self::FAILURE;
        }

        $counts = [
            'resources_scanned' => 0,
            'resources_with_resource_registered_event' => 0,
            'provenance_event_rows' => 0,
            'resources_with_origin_value' => 0,
            'origin_with_exact_legacy_declaration_event_candidate' => 0,
            'origin_candidate_with_owner_actor_match' => 0,
            'resources_with_harvest_date_value' => 0,
            'harvest_date_without_typed_claim_binding' => 0,
            'resources_with_quantity_value' => 0,
            'resources_with_quantity_unit' => 0,
            'resources_with_complete_quantity_pair' => 0,
            'resources_with_partial_quantity_pair' => 0,
            'complete_quantity_without_typed_claim_binding' => 0,
        ];

        SanctumScanResource::query()
            ->select([
                'id',
                'merchant_id',
                'origin_label',
                'occurred_on',
                'quantity',
                'unit',
            ])
            ->chunkById($chunkSize, function (Collection $resources) use (&$counts): void {
                $resourceIds = $resources->modelKeys();

                $eventsByResource = SanctumScanProvenanceEvent::query()
                    ->whereIn('resource_id', $resourceIds)
                    ->get([
                        'resource_id',
                        'event_type',
                        'location_label',
                        'verification_status',
                        'recorded_by_guard',
                        'recorded_by_id',
                    ])
                    ->groupBy('resource_id');

                foreach ($resources as $resource) {
                    $counts['resources_scanned']++;

                    /** @var Collection<int, SanctumScanProvenanceEvent> $events */
                    $events = $eventsByResource->get($resource->getKey(), collect());
                    $counts['provenance_event_rows'] += $events->count();

                    if ($events->contains(
                        fn (SanctumScanProvenanceEvent $event): bool => $event->event_type === 'resource_registered'
                    )) {
                        $counts['resources_with_resource_registered_event']++;
                    }

                    $origin = is_string($resource->origin_label)
                        ? trim($resource->origin_label)
                        : '';

                    if ($origin !== '') {
                        $counts['resources_with_origin_value']++;

                        // This is only a legacy correlation candidate, not a claim or verification.
                        $matchingOriginEvents = $events->filter(
                            fn (SanctumScanProvenanceEvent $event): bool => $event->event_type === 'origin_declared'
                                && $event->verification_status === 'merchant_declared'
                                && $event->location_label === $origin
                        );

                        if ($matchingOriginEvents->isNotEmpty()) {
                            $counts['origin_with_exact_legacy_declaration_event_candidate']++;

                            $ownerAttributed = $matchingOriginEvents->contains(
                                fn (SanctumScanProvenanceEvent $event): bool => $event->recorded_by_guard === 'merchant_api'
                                    && (int) $event->recorded_by_id === (int) $resource->merchant_id
                            );

                            if ($ownerAttributed) {
                                $counts['origin_candidate_with_owner_actor_match']++;
                            }
                        }
                    }

                    if ($resource->occurred_on !== null) {
                        $counts['resources_with_harvest_date_value']++;

                        // The current event model has no typed field/value binding for harvest dates.
                        $counts['harvest_date_without_typed_claim_binding']++;
                    }

                    $hasQuantity = $resource->quantity !== null;
                    $hasUnit = is_string($resource->unit) && trim($resource->unit) !== '';

                    if ($hasQuantity) {
                        $counts['resources_with_quantity_value']++;
                    }

                    if ($hasUnit) {
                        $counts['resources_with_quantity_unit']++;
                    }

                    if ($hasQuantity && $hasUnit) {
                        $counts['resources_with_complete_quantity_pair']++;

                        // The current event model has no typed field/value binding for quantity claims.
                        $counts['complete_quantity_without_typed_claim_binding']++;
                    } elseif ($hasQuantity || $hasUnit) {
                        $counts['resources_with_partial_quantity_pair']++;
                    }
                }
            }, 'id');

        $report = [
            'audit' => 'sanctum-scan-resource-claim-readiness',
            'mode' => 'read_only',
            'generated_at' => now()->toIso8601String(),
            'chunk_size' => $chunkSize,
            'counts' => $counts,
            'interpretation' => [
                'origin_event_matches_are_legacy_correlation_candidates_not_verified_claims',
                'owner_actor_match_is_a_local_account_match_not_proof_of_legal_identity',
                'harvest_date_and_quantity_have_no_typed_claim_binding_in_the_current_event_model',
                'quantity_and_unit_must_be_present_together_for_a_complete_quantity_claim',
                'the_audit_does_not_infer_historical_assertion_times_or_create_missing_provenance',
            ],
        ];

        if ($this->option('json')) {
            try {
                $this->line(json_encode(
                    $report,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ));
            } catch (JsonException) {
                $this->error('The audit report could not be encoded as JSON.');

                return self::FAILURE;
            }

            return self::SUCCESS;
        }

        $this->info('Sanctum Scan resource claim readiness audit (read-only)');
        $this->line('Generated at: '.$report['generated_at']);

        foreach ($counts as $name => $value) {
            $this->line(str_replace('_', ' ', ucfirst($name)).': '.$value);
        }

        $this->newLine();
        $this->comment('Origin event matches are legacy correlation candidates, not verified claims.');
        $this->comment('Harvest-date and quantity values have no typed claim binding in the current event model.');
        $this->comment('No resource or provenance records were changed.');

        return self::SUCCESS;
    }
}
