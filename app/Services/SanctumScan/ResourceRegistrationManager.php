<?php

namespace App\Services\SanctumScan;

use App\Models\Merchants\Merchant;
use App\Models\SanctumScanProvenanceEvent;
use App\Models\SanctumScanResource;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

final class ResourceRegistrationManager
{
    /**
     * Create the resource, its initial provenance declarations, and its public
     * scan reference as one atomic unit.
     *
     * The merchant identity is supplied from the authenticated guard. The
     * validated payload is never trusted to select the resource owner.
     *
     * @return array{
     *     resource: SanctumScanResource,
     *     issued: array{reference: string, record: \App\Models\SanctumScanReference}
     * }
     */
    public function register(
        Merchant $merchant,
        array $validated,
        ?DateTimeInterface $expiresAt,
        ScanReferenceIssuer $issuer
    ): array {
        return DB::transaction(function () use ($merchant, $validated, $expiresAt, $issuer): array {
            $resource = SanctumScanResource::create([
                'merchant_id' => $merchant->getKey(),
                'resource_type' => $validated['resource_type'],
                'display_name' => trim($validated['display_name']),
                'description' => $validated['description'] ?? null,
                'category' => trim($validated['category']),
                'reference_code' => $validated['reference_code'] ?? null,
                'variety' => $validated['variety'] ?? null,
                'origin_label' => $validated['origin_label'] ?? null,
                'occurred_on' => $validated['occurred_on'] ?? null,
                'quantity' => $validated['quantity'] ?? null,
                'unit' => $validated['unit'] ?? null,
                'scan_expires_in_days' => $validated['expires_in_days'] ?? null,
                'status' => 'published',
            ]);

            SanctumScanProvenanceEvent::create([
                'resource_id' => $resource->getKey(),
                'event_type' => 'resource_registered',
                'statement' => 'Resource details were submitted by the merchant and recorded by Sanctum Scan.',
                'verification_status' => 'merchant_declared',
                'recorded_by_guard' => 'merchant_api',
                'recorded_by_id' => $merchant->getKey(),
                'created_at' => now(),
            ]);

            if (! empty($validated['origin_label'])) {
                SanctumScanProvenanceEvent::create([
                    'resource_id' => $resource->getKey(),
                    'event_type' => 'origin_declared',
                    'statement' => 'The merchant declared this as the resource origin. This claim has not been independently verified.',
                    'location_label' => trim($validated['origin_label']),
                    'verification_status' => 'merchant_declared',
                    'recorded_by_guard' => 'merchant_api',
                    'recorded_by_id' => $merchant->getKey(),
                    'created_at' => now(),
                ]);
            }

            $issued = $issuer->issue(
                $resource->resource_type,
                (int) $resource->getKey(),
                $resource->display_name,
                $resource->description,
                $expiresAt,
                'merchant_api',
                (int) $merchant->getKey()
            );

            return [
                'resource' => $resource,
                'issued' => $issued,
            ];
        });
    }
}
