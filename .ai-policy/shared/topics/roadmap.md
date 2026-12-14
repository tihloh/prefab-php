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
2. Audit package quality and cross-module interoperability.
3. Design and implement the planned Chat module inside `packages/chat`.
4. Verify mirrors and release readiness, with explicit approval for publishing/workflow operations.
5. Maintain API docs, examples, tutorial and compatibility over time.
