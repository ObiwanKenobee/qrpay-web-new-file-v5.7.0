# ADR 0027 — Laravel Exchange Lifecycle Event Projection Mapping

**Status:** Proposed; implementation and protocol review required  
**Date:** 2026-12-02  
**Scope:** Mapping current Laravel exchange lifecycle events into protocol v0.1.0 event representations

## Context

The protocol event schema defines namespaced lifecycle event types such as `exchange.offer_issued`, `exchange.accepted`, and `exchange.dispatched`. The Laravel reference implementation stores application-specific values such as `offer_issued`, `offer_accepted`, and `dispatch_declared`.

The trust vocabularies also differ:

- Laravel guards: `merchant_api`, `api`, and `system`;
- Laravel declaration labels: `merchant_declared`, `buyer_declared`, and `system_recorded`;
- protocol actors: `participant` or `system`, with role `merchant`, `buyer`, or `system`;
- protocol claim classes: `participant_declared` or `system_recorded`.

Without an explicit mapping, an adapter could leak internal terminology into the protocol contract, misattribute a participant, or incorrectly elevate a declaration to a stronger trust class.

Repository evidence:
- `app/Services/SanctumScan/ExchangeEventRecorder.php` persists the implementation event type, recorder guard and ID, verification status, nullable `occurred_at`, and platform `created_at`.
- `app/Http/Controllers/Api/Merchant/SanctumScanExchangeMerchantController.php` records `offer_issued`, `dispatch_declared`, `offer_cancelled`, and `offer_expired`.
- `app/Http/Controllers/Api/User/SanctumScanExchangeController.php` records `offer_accepted`, `offer_declined`, `receipt_confirmed`, `offer_withdrawn`, and `offer_expired`.
- `docs/protocol/schemas/exchange-event.schema.json` defines the canonical namespaced event vocabulary and actor structure.
- `docs/protocol/schemas/common.schema.json` defines the accepted protocol claim-class vocabulary.

## Decision

The following mapping is proposed and recorded in `docs/protocol/mappings/laravel-exchange-lifecycle.v0.1.json`:

1. The eight implementation lifecycle event types map into seven canonical protocol event types. `offer_cancelled` and `offer_withdrawn` both map to `exchange.cancelled`, but retain distinct actor attribution and descriptions.
2. `merchant_api` plus `merchant_declared` maps to a participant merchant and `participant_declared`.
3. `api` plus `buyer_declared` maps to a participant buyer and `participant_declared`.
4. `system` plus `system_recorded` maps to a system actor and `system_recorded`; system actors do not receive a participant identifier.
5. `occurred_at` maps only from the nullable implementation `occurred_at`. `recorded_at` maps from implementation `created_at`. One MUST NOT be substituted for the other.
6. The event description maps from `description`. Event-specific data maps from `event_data` only where non-null and after projection authorization and field minimisation.
7. Event ID, exchange subject ID, and participant ID MUST be resolved from durable protocol-identifier mappings. Until ADR 0024 is accepted and implemented, no serializer may stringify local integer IDs or mint an identifier during a read. Missing mappings MUST fail closed.

The accompanying validator checks the mapping against the protocol event/common schemas and scans the reference implementation for literal lifecycle recorder calls so that additions or removals cannot silently drift from the mapping.

## Consequences and limitations

If accepted, this mapping gives independent implementers a precise translation contract and makes the current reference event vocabulary auditable.

It does not:
- implement an HTTP serializer or change the current Laravel API response;
- accept ADR 0024 or create protocol identifiers;
- establish a verified real-world action;
- turn a merchant or buyer declaration into independent verification;
- make event data public or authorize private projections;
- map payment, settlement, dispute, evidence, or verifier event families, which require their own reviewed mapping;
- change the database schema, event persistence, actor guards, or financial behaviour.

The mapping and its conformance validator remain draft work pending technical review. The protocol version remains 0.1.0.
