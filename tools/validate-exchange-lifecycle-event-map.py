#!/usr/bin/env python3
"""Validate the Laravel-to-protocol exchange lifecycle event mapping.

Uses only the Python standard library.
Run: python3 tools/validate-exchange-lifecycle-event-map.py
"""
from __future__ import annotations

import json
import re
import sys
from pathlib import Path
from typing import Any

ROOT = Path(__file__).resolve().parents[1]
MAPPING_PATH = ROOT / "docs/protocol/mappings/laravel-exchange-lifecycle.v0.1.json"
EVENT_SCHEMA_PATH = ROOT / "docs/protocol/schemas/exchange-event.schema.json"
COMMON_SCHEMA_PATH = ROOT / "docs/protocol/schemas/common.schema.json"
APP_PATH = ROOT / "app"

RECORDER_CALL = re.compile(
    r"""->record\s*\(\s*\$exchange\s*,\s*(['"])([a-z][a-z0-9_]*)\1"""
)
LIFECYCLE_PREFIXES = ("offer_", "dispatch_", "receipt_")

EXPECTED_PROTOCOL_EVENT_TYPES = {
    "offer_issued": "exchange.offer_issued",
    "offer_accepted": "exchange.accepted",
    "offer_declined": "exchange.declined",
    "dispatch_declared": "exchange.dispatched",
    "receipt_confirmed": "exchange.received",
    "offer_cancelled": "exchange.cancelled",
    "offer_withdrawn": "exchange.cancelled",
    "offer_expired": "exchange.expired",
}

EXPECTED_ACTOR_MAPPING = {
    ("merchant_api", "merchant_declared"): ("participant", "merchant", "participant_declared"),
    ("api", "buyer_declared"): ("participant", "buyer", "participant_declared"),
    ("system", "system_recorded"): ("system", "system", "system_recorded"),
}


def load_json(path: Path) -> dict[str, Any]:
    with path.open("r", encoding="utf-8") as handle:
        value = json.load(handle)
    if not isinstance(value, dict):
        raise ValueError(f"{path.relative_to(ROOT)} must contain a JSON object")
    return value


def discover_lifecycle_events() -> set[str]:
    discovered: set[str] = set()
    for source_path in APP_PATH.rglob("*.php"):
        source = source_path.read_text(encoding="utf-8")
        for match in RECORDER_CALL.finditer(source):
            event_type = match.group(2)
            if event_type.startswith(LIFECYCLE_PREFIXES):
                discovered.add(event_type)
    return discovered


def validate() -> list[str]:
    errors: list[str] = []
    try:
        mapping = load_json(MAPPING_PATH)
        event_schema = load_json(EVENT_SCHEMA_PATH)
        common_schema = load_json(COMMON_SCHEMA_PATH)
    except (OSError, json.JSONDecodeError, ValueError) as exc:
        return [f"could not load mapping or schema input: {exc}"]

    if mapping.get("mapping_version") != "0.1.0-draft":
        errors.append("mapping_version must be 0.1.0-draft")
    if mapping.get("protocol_version") != "0.1.0":
        errors.append("protocol_version must match the current schema package (0.1.0)")
    if mapping.get("scope") != "exchange.lifecycle":
        errors.append("scope must be exchange.lifecycle")
    if mapping.get("status") != "proposed":
        errors.append("mapping must remain proposed pending review")

    event_types = set(event_schema.get("properties", {}).get("event_type", {}).get("enum", []))
    subject_types = set(event_schema.get("properties", {}).get("subject", {}).get("properties", {}).get("type", {}).get("enum", []))
    actor_types = set(event_schema.get("properties", {}).get("actor", {}).get("properties", {}).get("actor_type", {}).get("enum", []))
    actor_roles = set(event_schema.get("properties", {}).get("actor", {}).get("properties", {}).get("role", {}).get("enum", []))
    claim_classes = set(common_schema.get("$defs", {}).get("claimSource", {}).get("enum", []))

    projection = mapping.get("field_projection", {})
    if projection.get("subject_type") not in subject_types:
        errors.append("field_projection.subject_type is not allowed by exchange-event.schema.json")
    expected_sources = {
        "event_id_source": "resolved_event_protocol_id",
        "subject_id_source": "resolved_exchange_protocol_id",
        "actor_id_source": "resolved_participant_protocol_id",
        "description_source": "description",
        "data_source": "event_data",
        "occurred_at_source": "occurred_at",
        "recorded_at_source": "created_at",
    }
    for key, expected in expected_sources.items():
        if projection.get(key) != expected:
            errors.append(f"field_projection.{key} must be {expected}")
    if projection.get("occurred_at_source") == projection.get("recorded_at_source"):
        errors.append("occurred_at and recorded_at must remain distinct")
    if projection.get("omit_data_when_null") is not True:
        errors.append("null event_data must be omitted")

    identifier_rules = mapping.get("identifier_resolution", {})
    if identifier_rules.get("requires_accepted_adr") != "0024":
        errors.append("identifier resolution must require acceptance of ADR 0024")
    if identifier_rules.get("fallback_to_internal_integer_ids") is not False:
        errors.append("integer-ID fallback must explicitly be forbidden")
    if identifier_rules.get("missing_mapping_behavior") != "fail_closed":
        errors.append("missing protocol identifiers must fail closed")

    declaration_entries = mapping.get("declaration_class_mapping", [])
    declaration_classes = {
        entry.get("implementation_verification_status"): entry.get("protocol_claim_class")
        for entry in declaration_entries
    }
    if len(declaration_classes) != len(declaration_entries):
        errors.append("declaration_class_mapping contains duplicate implementation statuses")
    if declaration_classes != {
        "merchant_declared": "participant_declared",
        "buyer_declared": "participant_declared",
        "system_recorded": "system_recorded",
    }:
        errors.append("declaration status mapping differs from the audited lifecycle mapping")
    for value in declaration_classes.values():
        if value not in claim_classes:
            errors.append(f"claim class {value!r} is not allowed by common.schema.json")

    entries = mapping.get("events")
    if not isinstance(entries, list) or not entries:
        return errors + ["events must be a non-empty array"]

    mapped: dict[str, dict[str, Any]] = {}
    for index, entry in enumerate(entries):
        label = f"events[{index}]"
        if not isinstance(entry, dict):
            errors.append(f"{label} must be an object")
            continue
        internal_type = entry.get("implementation_event_type")
        if not isinstance(internal_type, str) or not internal_type:
            errors.append(f"{label}.implementation_event_type must be non-empty")
            continue
        if internal_type in mapped:
            errors.append(f"duplicate implementation event type: {internal_type}")
        mapped[internal_type] = entry

        expected_protocol_type = EXPECTED_PROTOCOL_EVENT_TYPES.get(internal_type)
        if entry.get("protocol_event_type") != expected_protocol_type:
            errors.append(f"{internal_type}: protocol event mapping must be {expected_protocol_type!r}")
        if entry.get("protocol_event_type") not in event_types:
            errors.append(f"{internal_type}: protocol event type is not allowed by exchange-event.schema.json")
        if entry.get("protocol_actor_type") not in actor_types:
            errors.append(f"{internal_type}: protocol actor type is not allowed by exchange-event.schema.json")
        if entry.get("protocol_actor_role") not in actor_roles:
            errors.append(f"{internal_type}: protocol actor role is not allowed by exchange-event.schema.json")
        if entry.get("protocol_claim_class") not in claim_classes:
            errors.append(f"{internal_type}: protocol claim class is not allowed by common.schema.json")
        if entry.get("protocol_claim_class") != declaration_classes.get(entry.get("implementation_verification_status")):
            errors.append(f"{internal_type}: declaration-status conversion is inconsistent")

        expected_actor = EXPECTED_ACTOR_MAPPING.get(
            (entry.get("actor_guard"), entry.get("implementation_verification_status"))
        )
        actual_actor = (
            entry.get("protocol_actor_type"),
            entry.get("protocol_actor_role"),
            entry.get("protocol_claim_class"),
        )
        if expected_actor is None or actual_actor != expected_actor:
            errors.append(f"{internal_type}: actor/claim mapping is not an approved lifecycle combination")

    discovered = discover_lifecycle_events()
    mapped_types = set(mapped)
    for event_type in sorted(discovered - mapped_types):
        errors.append(f"source lifecycle event has no protocol mapping: {event_type}")
    for event_type in sorted(mapped_types - discovered):
        errors.append(f"mapping references an event type not found in app source: {event_type}")

    return errors


def main() -> int:
    errors = validate()
    if errors:
        for error in errors:
            print(f"ERROR: {error}", file=sys.stderr)
        return 1

    mapping = load_json(MAPPING_PATH)
    print(
        "Exchange lifecycle event mapping is structurally consistent: "
        f"{len(mapping['events'])} source event types mapped to protocol event types."
    )
    print("No runtime serializer or stable protocol identifiers are asserted by this check.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
