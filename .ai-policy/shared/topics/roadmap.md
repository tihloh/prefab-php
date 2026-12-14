# Prefab PHP goal and roadmap

Last reconciled: 2026-12-14. Detailed prioritized checklist: [roadmap work items](roadmap/chunks/memory-0001.md).

## Goal

Deliver a dependable PHP building-block ecosystem that applications can adopt incrementally: independent modules, useful interoperability when combined, no forced full framework, clear APIs, safe defaults, reliable tests, accurate documentation and predictable unified releases.

A key application-level outcome is to enable PortalX to provide customer support through a responsive Prefab Chat experience with an AI bot powered by the optional Prefab AI module. Chat must own the conversation layer, AI must own provider/model capabilities, and the host application must retain control of identity, permissions, business context and actions.

## Completion criteria

- Packages have bounded responsibilities and work independently where their purpose allows.
- Compatible modules integrate through documented, tested Core contracts, Auto-Wiring, Fluent Extensions or object interoperability.
- Optional integrations stay optional; package installation does not silently trigger business behavior.
- APIs, PHP requirements, Composer metadata, tests, examples and installation docs agree.
- CI covers all packages and meaningful cross-package combinations on supported PHP versions.
- Catalog, tutorial, release guide, split matrix, mirrors and Packagist describe the same package family.
- Official mirrors are generated from monorepo subtrees and use unified Prefab release versions.
- Prefab Chat can operate without AI; the optional Prefab AI integration can produce bot replies through the same persisted Chat conversation, while host-owned authorization and business rules remain enforced.

## Current priority

1. Reconcile stale AI/package information in release documentation.
2. Resolve the pre-existing auth-server PHP 8.1 Composer/CI failure.
3. Audit package quality and cross-module interoperability.
4. Design and implement the planned Chat module inside `packages/chat`, including the optional customer-support bot integration with Prefab AI.
5. Verify mirrors and release readiness, with explicit approval for publishing/workflow operations.
6. Maintain API docs, examples, tutorial and compatibility over time.
