# Protocol implementation mappings

This directory records explicit mappings between the draft protocol vocabulary and the current Laravel reference implementation.

Mappings are implementation adapters, not additional protocol object types. They do not authorize new API responses, disclose private event data, establish identity, or assert that an event is independently verified.

## Current mappings

- [Laravel exchange lifecycle event mapping v0.1](laravel-exchange-lifecycle.v0.1.json) — maps the eight exchange lifecycle event names, actor guards, declaration labels, and timestamp sources into the canonical protocol event vocabulary.

## Identifier and trust boundary

The current Laravel event store uses local integer IDs and internal actor guards. Protocol-facing event IDs, exchange subject IDs, and participant IDs must come from durable mappings. The candidate mapping therefore names required identifier resolvers but does not implement or invent them.

Until ADR 0024 is accepted and implemented:

- do not stringify local integer primary keys;
- do not mint identifiers during serialization;
- fail closed when an event, exchange, or participant protocol identifier is unavailable;
- preserve system actors without a participant identifier;
- keep `occurred_at` distinct from platform `created_at`;
- preserve declarations as declarations;
- apply projection-specific authorization and data minimisation before including event data.

The mapping is proposed and must be reviewed alongside ADR 0027. The package version remains draft 0.1.0.
