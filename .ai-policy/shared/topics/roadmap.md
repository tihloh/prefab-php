# Prefab PHP goal and roadmap

Last reconciled: 2026-12-14. Detailed prioritized checklist: [roadmap work items](roadmap/chunks/memory-0001.md).

## Goal

Deliver a dependable PHP building-block ecosystem that applications can adopt incrementally: independent modules, useful interoperability when combined, no forced full framework, clear APIs, safe defaults, reliable tests, accurate documentation and predictable unified releases.

## Completion criteria

- Packages have bounded responsibilities and work independently where their purpose allows.
- Compatible modules integrate through documented, tested Core contracts, Auto-Wiring, Fluent Extensions or object interoperability.
- Optional integrations stay optional; package installation does not silently trigger business behavior.
- APIs, PHP requirements, Composer metadata, tests, examples and installation docs agree.
- CI covers all packages and meaningful cross-package combinations on supported PHP versions.
- Catalog, tutorial, release guide, split matrix, mirrors and Packagist describe the same package family.
- Official mirrors are generated from monorepo subtrees and use unified Prefab release versions.

## Current priority

1. Reconcile stale AI/package information in release documentation.
2. Resolve the pre-existing auth-server PHP 8.1 Composer/CI failure.
3. Audit package quality and cross-module interoperability.
4. Design and implement the planned Chat module inside `packages/chat`.
5. Verify mirrors and release readiness, with explicit approval for publishing/workflow operations.
6. Maintain API docs, examples, tutorial and compatibility over time.
