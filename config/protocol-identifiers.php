<?php

use App\Models\Merchants\Merchant;
use App\Models\SanctumScanExchange;
use App\Models\SanctumScanExchangeDispute;
use App\Models\SanctumScanExchangeDisputeEvidence;
use App\Models\SanctumScanExchangeEvent;
use App\Models\SanctumScanExchangePaymentEvidence;
use App\Models\SanctumScanIndependentAttestation;
use App\Models\SanctumScanProvenanceEvent;
use App\Models\SanctumScanReference;
use App\Models\SanctumScanResource;
use App\Models\SanctumScanVerifierInstitution;
use App\Models\User;

return [
    /*
    |--------------------------------------------------------------------------
    | Protocol identifier issuance gate
    |--------------------------------------------------------------------------
    |
    | Keep disabled until ADR 0024, the object vocabulary, schema compatibility
    | plan, and registry storage decision have been accepted and reviewed.
    |
    */
    'enabled' => env('SANCTUM_SCAN_PROTOCOL_IDENTIFIERS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Stable subject codes
    |--------------------------------------------------------------------------
    |
    | These codes are persisted in the registry. They are not PHP class names,
    | database table names, user input, or protocol object-type segments.
    |
    */
    'subjects' => [
        'user_account' => [
            'object_type' => 'participant',
            'model' => User::class,
        ],
        'merchant_account' => [
            'object_type' => 'participant',
            'model' => Merchant::class,
        ],
        'scan_reference' => [
            'object_type' => 'scan-reference',
            'model' => SanctumScanReference::class,
        ],
        'economic_resource' => [
            'object_type' => 'resource',
            'model' => SanctumScanResource::class,
        ],
        'exchange_offer' => [
            'object_type' => 'exchange',
            'model' => SanctumScanExchange::class,
        ],
        'exchange_event' => [
            'object_type' => 'exchange-event',
            'model' => SanctumScanExchangeEvent::class,
        ],
        'resource_provenance_event' => [
            'object_type' => 'exchange-event',
            'model' => SanctumScanProvenanceEvent::class,
        ],
        'payment_evidence' => [
            'object_type' => 'evidence',
            'model' => SanctumScanExchangePaymentEvidence::class,
        ],
        'dispute_evidence' => [
            'object_type' => 'evidence',
            'model' => SanctumScanExchangeDisputeEvidence::class,
        ],
        'exchange_dispute' => [
            'object_type' => 'dispute',
            'model' => SanctumScanExchangeDispute::class,
        ],
        'independent_attestation' => [
            'object_type' => 'attestation',
            'model' => SanctumScanIndependentAttestation::class,
        ],
        'verifier_institution' => [
            'object_type' => 'verifier-institution',
            'model' => SanctumScanVerifierInstitution::class,
        ],
    ],
];
