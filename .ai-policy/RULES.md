# Prefab PHP — project-specific AI and engineering rules

The global `tihloh/ai-policy/RULES.md` remains authoritative for agent ownership, privacy, security, memory format, cross-project defaults and approval boundaries. This file adds Prefab PHP constraints; it does not weaken global rules.

## Product goal

Build modular, reusable, independent and adaptive PHP building blocks that become more useful together, without requiring a full framework or forcing an application's structure. Prefab automates reusable infrastructure plumbing while leaving explicit business decisions to the host application.

## Source of truth and branches

- `tihloh/prefab-php` is the source of truth for official package source, tests, examples, docs and unified releases.
- Develop official modules under `packages/<module>/`. Individual `tihloh/prefab-*` repositories are generated distribution mirrors, not independent development projects.
- `main` is the active accepted branch. The existing `develop` branch has an older layout; do not assume it is current or merge it without explicit user direction.
- Do not fix a package by editing its mirror directly. Make the change in the monorepo, test it, then follow the approved release/split process.
- Do not modify or trigger `.github/workflows/split-packages.yml`, create release tags, publish packages or force-update mirrors without explicit user approval. The current workflow force-pushes generated mirror `main` branches.

## Module architecture

- Each feature module should remain independently useful and framework-independent. Applications install only the capabilities they need.
- Reuse Prefab Core for shared runtime/infrastructure where required; do not duplicate Core services or introduce a parallel framework.
- Keep optional integrations optional. Use Composer `suggest` for genuinely optional capabilities; require another package only when the module cannot perform its advertised core function without it.
- Prefer established integration mechanisms: Auto-Wiring for compatible infrastructure, Fluent Extensions for explicit optional actions, and object interoperability for compatible values/contracts.
- Explicit application configuration wins over inferred auto-wiring.
- Do not hide business behavior behind package installation. Outbound messages, notifications and other business actions must be requested explicitly by the application.
- Preserve application-owned schemas, PDO connections and project structure where possible. Do not require a Prefab-specific business schema without a clear need and migration plan.
- Check current APIs and versions before implementing; do not infer capabilities from a README alone.

## Package conventions and quality

- Follow each package's established Composer name, namespace, directory structure, PHP baseline and coding conventions. The family generally targets PHP 8.1+; verify package metadata before changing compatibility.
- Keep package tests runnable without unnecessary external services or paid provider calls. Separate deterministic fixtures/smoke tests from optional live-provider tests.
- Test standalone package use and relevant Core/other-module integrations. Add regression coverage for bug fixes and compatibility-sensitive behavior.
- Keep Composer metadata, package README, examples, root module catalog, CI matrix and release documentation synchronized when adding, renaming or materially changing a module.
- Avoid framework dependencies, parallel helper libraries and broad abstractions without demonstrated need.

## Unified releases and distribution mirrors

- Official packages share the monorepo's unified release version; mirrors do not own independent release lines.
- The split workflow is operationally sensitive: it performs `git push --force` to package mirror `main` branches and may publish immutable version tags.
- Before a release, verify changes on `main`, green CI, Composer validation, package and integration tests, current docs, target repositories and publishing permissions.
- Publishing and split-workflow changes require explicit user approval. Approval to implement or test package source code does not imply approval to publish.

## Project memory

- This repository is public. Memory, roadmap entries, examples and commit history are publicly readable.
- Never store secrets, credentials, private customer information or private deployment details.
- Follow the global ownership model: agents write only their own namespace by default; shared memory and project policy changes require explicit user approval.
- Record source, date, status and attribution. Distinguish confirmed state from proposals and open questions.
