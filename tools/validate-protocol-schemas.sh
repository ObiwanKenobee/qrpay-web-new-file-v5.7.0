#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SCHEMA_DIR="${ROOT_DIR}/docs/protocol/schemas"

if ! command -v ajv >/dev/null 2>&1; then
    echo "AJV CLI is required. Install with: npm install --global ajv-cli@5.0.0 ajv-formats@3.0.1" >&2
    exit 1
fi

AJV_COMMON_ARGS=(
    --spec=draft2020
    -c ajv-formats
    -r "${SCHEMA_DIR}/common.schema.json"
)

schema_names=(
    scan-reference
    economic-resource
    exchange-offer
    exchange-event
    evidence-record
    dispute
    attestation
    verifier-institution
    provenance-manifest
)

for schema_name in "${schema_names[@]}"; do
    echo "Validating ${schema_name} example..."
    ajv validate "${AJV_COMMON_ARGS[@]}" \
        -s "${SCHEMA_DIR}/${schema_name}.schema.json" \
        -d "${SCHEMA_DIR}/examples/${schema_name}.json"
done

echo "Validating dispute lifecycle state fixtures..."
for state in open resolved withdrawn; do
    ajv validate "${AJV_COMMON_ARGS[@]}" \
        -s "${SCHEMA_DIR}/dispute.schema.json" \
        -d "${SCHEMA_DIR}/examples/dispute-${state}.json"
done

echo "Validating exchange-offer lifecycle state fixtures..."
for state in accepted declined dispatched received cancelled expired; do
    ajv validate "${AJV_COMMON_ARGS[@]}" \
        -s "${SCHEMA_DIR}/exchange-offer.schema.json" \
        -d "${SCHEMA_DIR}/examples/exchange-offer-${state}.json"
done

echo "Checking that invalid protocol fixtures are rejected..."
expect_invalid() {
    local schema_name="$1"
    local fixture_name="$2"

    echo "Expecting rejection: ${fixture_name}"
    ajv test "${AJV_COMMON_ARGS[@]}" \
        -s "${SCHEMA_DIR}/${schema_name}.schema.json" \
        -d "${SCHEMA_DIR}/invalid/${fixture_name}.json" \
        --invalid
}

expect_invalid exchange-offer exchange-offer-missing-buyer
expect_invalid scan-reference scan-reference-invalid-date-time
expect_invalid dispute dispute-invalid-status
expect_invalid dispute dispute-proposed-missing-proposal
expect_invalid dispute dispute-open-with-withdrawn-at
expect_invalid attestation attestation-invalid-outcome
expect_invalid verifier-institution verifier-institution-invalid-country-code
expect_invalid exchange-offer exchange-offer-accepted-missing-accepted-at
expect_invalid exchange-offer exchange-offer-declined-missing-declined-at
expect_invalid exchange-offer exchange-offer-dispatched-missing-dispatched-at
expect_invalid exchange-offer exchange-offer-received-missing-dispatched-at
expect_invalid exchange-offer exchange-offer-cancelled-after-dispatch
expect_invalid exchange-offer exchange-offer-expired-without-expiry
expect_invalid exchange-offer exchange-offer-offered-with-accepted-at
expect_invalid exchange-offer exchange-offer-declined-with-accepted-at
expect_invalid exchange-offer exchange-offer-dispatched-missing-accepted-at
expect_invalid exchange-offer exchange-offer-received-missing-received-at
expect_invalid exchange-offer exchange-offer-cancelled-missing-cancelled-at
expect_invalid exchange-offer exchange-offer-expired-after-acceptance

echo "Validating Laravel exchange lifecycle event mapping..."
python3 "${ROOT_DIR}/tools/validate-exchange-lifecycle-event-map.py"


echo "Validating M043 registry audit report contract..."
ajv validate "${AJV_COMMON_ARGS[@]}" \
    -s "${ROOT_DIR}/docs/protocol/identifiers/registry-audit-report.schema.json" \
    -d "${ROOT_DIR}/docs/protocol/identifiers/examples/registry-audit-report.example.json"
ajv test "${AJV_COMMON_ARGS[@]}" \
    -s "${ROOT_DIR}/docs/protocol/identifiers/registry-audit-report.schema.json" \
    -d "${ROOT_DIR}/docs/protocol/identifiers/invalid/registry-audit-report-wrong-object-type.json" \
    --invalid
ajv test "${AJV_COMMON_ARGS[@]}" \
    -s "${ROOT_DIR}/docs/protocol/identifiers/registry-audit-report.schema.json" \
    -d "${ROOT_DIR}/docs/protocol/identifiers/invalid/registry-audit-report-missing-subject.json" \
    --invalid
ajv test "${AJV_COMMON_ARGS[@]}" \
    -s "${ROOT_DIR}/docs/protocol/identifiers/registry-audit-report.schema.json" \
    -d "${ROOT_DIR}/docs/protocol/identifiers/invalid/registry-audit-report-raw-protocol-id.json" \
    --invalid

echo "Protocol schema conformance checks passed."
