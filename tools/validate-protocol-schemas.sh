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
    provenance-manifest
)

for schema_name in "${schema_names[@]}"; do
    echo "Validating ${schema_name} example..."
    ajv validate "${AJV_COMMON_ARGS[@]}" \
        -s "${SCHEMA_DIR}/${schema_name}.schema.json" \
        -d "${SCHEMA_DIR}/examples/${schema_name}.json"
done

echo "Checking that invalid protocol fixtures are rejected..."
ajv test "${AJV_COMMON_ARGS[@]}" \
    -s "${SCHEMA_DIR}/exchange-offer.schema.json" \
    -d "${SCHEMA_DIR}/invalid/exchange-offer-missing-buyer.json" \
    --invalid

ajv test "${AJV_COMMON_ARGS[@]}" \
    -s "${SCHEMA_DIR}/scan-reference.schema.json" \
    -d "${SCHEMA_DIR}/invalid/scan-reference-invalid-date-time.json" \
    --invalid

echo "Protocol schema conformance checks passed."
