# Prefab PHP architecture — shared project topic

Status: confirmed product direction, reconciled 2026-12-14.
Sources: repository README, package documentation, release guide and user-confirmed monorepo/mirror decisions.

## Product goal

Prefab is a set of PHP building blocks—not a full-stack framework. An application may install one package, combine compatible packages, retain its own structure and existing database, and gain reusable capabilities incrementally.

The product promise is **Modular · Reusable · Independent · Adaptive · Better Together**.

## Architectural invariants

1. **Independent modules:** Each feature package should provide useful functionality on its own. Applications install only what they need.
2. **Better together:** Compatible modules may gain integration through shared Core infrastructure and established integration mechanisms.
3. **Auto-Wiring:** Connect compatible infrastructure when safe and unambiguous. Explicit application configuration wins.
4. **Fluent Extensions:** A capability-owning module may add explicit optional actions to another module without hard-coding that dependency into the target.
5. **Object interoperability:** Compatible objects and contracts should fit together without unnecessary wrappers.
6. **No hidden business policy:** Prefab automates plumbing. The host application explicitly decides business actions such as sending external messages or notifications.
7. **Framework independence:** Do not require an application to adopt a full framework, directory layout or Prefab-specific business schema.
8. **Core reuse:** Use Prefab Core for shared runtime/infrastructure where appropriate; do not duplicate its database, session, cache, diagnostics or runtime services.

## Monorepo and release model

- `tihloh/prefab-php` is the source of truth.
- Develop official package code in `packages/<module>/`.
- Package repositories are generated distribution mirrors for Composer/Packagist.
- Official packages use a unified Prefab release version; mirrors do not have independent version lines.
- `main` is the active source-of-truth branch. The existing `develop` branch has an older layout and is not assumed current.

## Package design checklist

Before adding or materially changing a module:

- Check current Prefab modules and APIs before creating a duplicate capability.
- Define the module's responsibility and what it explicitly does not own.
- Keep optional integrations optional and avoid unnecessary mandatory dependencies.
- Reuse existing Core contracts/services where needed.
- Define stable public APIs and backward-compatibility expectations.
- Provide deterministic tests, relevant integration tests, usage examples and installation guidance.
- Update the root catalog, CI and release documentation when package inventory or behavior changes.

The repository's current Composer metadata is authoritative for each package's exact PHP baseline, namespace, dependencies and scripts.
