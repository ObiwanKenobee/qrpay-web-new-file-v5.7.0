#!/usr/bin/env python3
"""Audit repository readiness for ADR 0024 stable protocol identifiers.

This is a read-only inventory audit. It does not allocate IDs or edit schemas.
Run from any directory: python3 tools/audit-protocol-identifier-readiness.py
"""
from __future__ import annotations

import json
import re
import sys
from pathlib import Path
from typing import Any

ROOT = Path(__file__).resolve().parents[1]
ADR_PATH = ROOT / "docs/decisions/0024-stable-protocol-identifiers.md"
INVENTORY_PATH = ROOT / "docs/protocol/identifiers/object-inventory.v0.1.json"
COMMON_SCHEMA_PATH = ROOT / "docs/protocol/schemas/common.schema.json"

OBJECT_ROW = re.compile(r"^\|\s*([^|]+?)\s*\|\s*`([a-z-]+)`\s*\|$")
UUID_URN_TEMPLATE = (
    r"^urn:sanctum-scan:(?P<object_type>{types}):"
    r"[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$"
)


def load_json(path: Path) -> dict[str, Any]:
    with path.open("r", encoding="utf-8") as handle:
        value = json.load(handle)
    if not isinstance(value, dict):
        raise ValueError(f"{path.relative_to(ROOT)} must contain a JSON object")
    return value


def collect_identifier_values(value: Any, path: str = "$") -> list[tuple[str, str]]:
    found: list[tuple[str, str]] = []
    if isinstance(value, dict):
        for key, child in value.items():
            child_path = f"{path}/{key}"
            if key in {"id", "resource_id", "participant_id"} and isinstance(child, str):
                found.append((child_path, child))
            elif key in {"review_refs", "attestation_refs"} and isinstance(child, list):
                found.extend(
                    (f"{child_path}[{index}]", item)
                    for index, item in enumerate(child)
                    if isinstance(item, str)
                )
            found.extend(collect_identifier_values(child, child_path))
    elif isinstance(value, list):
        for index, child in enumerate(value):
            found.extend(collect_identifier_values(child, f"{path}[{index}]"))
    return found


def audit() -> tuple[list[str], list[str]]:
    errors: list[str] = []
    findings: list[str] = []

    try:
        adr = ADR_PATH.read_text(encoding="utf-8")
        inventory = load_json(INVENTORY_PATH)
        common = load_json(COMMON_SCHEMA_PATH)
    except (OSError, json.JSONDecodeError, ValueError) as exc:
        return [f"Required audit input could not be read: {exc}"], findings

    status_line = next(
        (line for line in adr.splitlines() if line.strip().startswith("**Status:**")),
        "",
    )
    if not status_line:
        errors.append("ADR 0024 has no Status line")
    elif "Proposed" in status_line:
        findings.append("ADR 0024 is still Proposed; identifier issuance remains blocked.")
    elif "Accepted" not in status_line and "Implemented" not in status_line:
        findings.append(f"ADR 0024 status needs manual review: {status_line}")

    adr_types: set[str] = set()
    in_type_table = False
    for line in adr.splitlines():
        if line.strip() == "| Object | Type segment |":
            in_type_table = True
            continue
        if in_type_table:
            match = OBJECT_ROW.match(line.strip())
            if match:
                adr_types.add(match.group(2))
            elif line.strip().startswith("|---"):
                continue
            else:
                break

    inventory_types = {
        item.get("object_type")
        for item in inventory.get("object_types", [])
        if isinstance(item, dict)
    }
    if adr_types != inventory_types:
        errors.append(
            "ADR object vocabulary and machine-readable inventory differ: "
            f"ADR-only={sorted(adr_types - inventory_types)}, "
            f"inventory-only={sorted(inventory_types - adr_types)}"
        )
    if len(inventory_types) != len(inventory.get("object_types", [])):
        errors.append("Inventory has duplicate or missing object_type entries")

    max_type_length = max((len(value) for value in inventory_types), default=0)
    profile = inventory.get("canonical_profile", {})
    calculated_max = len("urn:sanctum-scan:") + max_type_length + 1 + 36
    if profile.get("max_identifier_length") != calculated_max:
        errors.append(
            "max_identifier_length is inconsistent with the current type vocabulary "
            f"(expected {calculated_max})"
        )

    identifier_pattern = common.get("$defs", {}).get("identifier", {}).get("pattern")
    if identifier_pattern == "^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$":
        findings.append("common.schema.json still accepts broad opaque strings; UUIDv4 URN enforcement is pending.")
    else:
        findings.append("common.schema.json identifier pattern changed; re-review schema and fixture compatibility.")

    for item in inventory.get("object_types", []):
        for schema_path in item.get("schema_files", []):
            if not (ROOT / schema_path).is_file():
                errors.append(f"{item.get('object_type')}: missing schema file {schema_path}")
        for source in item.get("backing_sources", []):
            model_path = source.get("model_path")
            if model_path and not (ROOT / model_path).is_file():
                errors.append(f"{item.get('object_type')}: missing model {model_path}")
            migration_path = source.get("migration_path")
            table = source.get("table")
            if migration_path:
                migration = ROOT / migration_path
                if not migration.is_file():
                    errors.append(f"{item.get('object_type')}: missing migration {migration_path}")
                else:
                    content = migration.read_text(encoding="utf-8")
                    if table and f"Schema::create('{table}'" not in content:
                        errors.append(f"{item.get('object_type')}: migration does not create {table}")

    reference_migration = ROOT / "database/migrations/2026_11_13_130000_create_sanctum_scan_references_table.php"
    issuer_path = ROOT / "app/Services/SanctumScan/ScanReferenceIssuer.php"
    if reference_migration.is_file() and issuer_path.is_file():
        reference_migration_text = reference_migration.read_text(encoding="utf-8")
        issuer_text = issuer_path.read_text(encoding="utf-8")
        if "reference_hash" not in reference_migration_text or "hash('sha256'" not in issuer_text:
            errors.append("Scan-token hash separation could not be confirmed from source")
        if "random_bytes(32)" not in issuer_text:
            errors.append("Scan-token generator no longer shows the 256-bit random_bytes source")
        else:
            findings.append("Scan token is a separate 256-bit random lookup secret stored by SHA-256 hash.")
    else:
        errors.append("Scan reference migration or issuer source is missing")

    schema_gaps = [
        item.get("object_type")
        for item in inventory.get("object_types", [])
        if item.get("status") == "schema_gap"
    ]
    unresolved = inventory.get("unresolved_references", [])
    if schema_gaps:
        findings.append("Dedicated schemas are still missing for: " + ", ".join(schema_gaps))
    if unresolved:
        findings.append("Unresolved typed references remain: " + ", ".join(
            item.get("field", "unknown") for item in unresolved
        ))

    example_paths = [
        "docs/protocol/schemas/examples/scan-reference.json",
        "docs/protocol/schemas/examples/economic-resource.json",
        "docs/protocol/schemas/examples/exchange-offer.json",
        "docs/protocol/schemas/examples/exchange-event.json",
        "docs/protocol/schemas/examples/evidence-record.json",
        "docs/protocol/schemas/examples/provenance-manifest.json",
    ]
    types_pattern = "|".join(re.escape(value) for value in sorted(inventory_types))
    canonical_id = re.compile(UUID_URN_TEMPLATE.format(types=types_pattern))
    seen = 0
    invalid_values: list[str] = []
    for example_path in example_paths:
        path = ROOT / example_path
        if not path.is_file():
            errors.append(f"Missing protocol example: {example_path}")
            continue
        try:
            example = load_json(path)
        except (OSError, json.JSONDecodeError, ValueError) as exc:
            errors.append(f"Invalid JSON example {example_path}: {exc}")
            continue
        for pointer, value in collect_identifier_values(example):
            seen += 1
            if not canonical_id.fullmatch(value):
                invalid_values.append(f"{example_path}{pointer}={value}")

    if invalid_values:
        findings.append(
            f"{len(invalid_values)} of {seen} identifier-shaped example values are not canonical UUIDv4 URNs; "
            "replace them together after ADR 0024 acceptance."
        )
    else:
        findings.append(f"All {seen} identifier-shaped example values match the proposed UUIDv4 URN profile.")

    return errors, findings


def main() -> int:
    errors, findings = audit()
    if errors:
        for item in errors:
            print(f"ERROR: {item}", file=sys.stderr)
        return 1

    print("Repository inventory audit: internally consistent.")
    for item in findings:
        print(f"FINDING: {item}")
    print("IMPLEMENTATION READINESS: BLOCKED pending ADR 0024 and listed schema/persistence decisions.")
    print("This audit does not allocate identifiers, modify schemas, or prove runtime behaviour.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
