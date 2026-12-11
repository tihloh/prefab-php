---
name: prefab-web-development
description: Build and refactor Prefab PHP websites, APIs and database-backed applications using Core, Routes and Input. Use for project setup, Composer dependencies, configuration, routing, validation, CRUD, migrations, database queries, diagnostics, integration planning and testing.
---

# Prefab Web Development

1. Inspect the host project's README, composer.json, composer.lock, PHP version, entry point, configuration and existing services. Identify installed Prefab package versions; inspect matching released docs/source or local vendor code before choosing APIs. Main-branch examples may describe unreleased behavior.
2. Select only required modules. Use Core for shared database, environment, sessions, cache and diagnostics; Routes for HTTP routing; Input for normalization and validation. Do not install the retired prefab-database package. Preserve the existing application architecture and schema.
3. Reuse configured managers and PDO/DatabaseInterface; prefer supported Core query/transaction APIs, bound parameters and allowlisted identifiers. Keep SQL-file migration workflows intact; baseline only an empty database, track upgrades, test preservation of existing data.
4. Register clean, named routes with the existing router and use its URL generator. Keep authorization and CSRF checks on mutations. Validate and deeply whitelist input using Input before writes; never pass raw request arrays to persistence.
5. Use explicit configuration first; auto-wire compatible infrastructure only. Check manager explain() or PrefabRuntime::inspect() where supported. Treat missing or ambiguous providers as configuration errors. Keep business side effects explicit and verify fluent extensions against installed versions.
6. Verify dependency resolution and PHP extensions, syntax, happy/error paths, unauthorized access, database rollback and existing behavior. Update copy-paste-ready setup, migration and verification instructions with changes. Report what was actually run and what is unverified.

Read only relevant documentation:
- [Getting started](https://github.com/tihloh/prefab-php/blob/main/docs/getting-started.md)
- [Core](https://github.com/tihloh/prefab-php/tree/main/packages/core), [Routes](https://github.com/tihloh/prefab-php/tree/main/packages/routes), [Input](https://github.com/tihloh/prefab-php/tree/main/packages/input)
- [Auto-Wiring](https://github.com/tihloh/prefab-php/blob/main/docs/auto-integration.md), [Fluent Extensions](https://github.com/tihloh/prefab-php/blob/main/docs/fluent-extensions.md)

For authentication, UI, files, application services or AI, load the matching specialized skill. If a native capability is absent, document the gap and prefer a compatible upgrade or a narrowly scoped application implementation. Never create a parallel framework or silently add dependencies.
