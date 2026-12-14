# Prefab PHP — shared project memory

Owner: shared project memory, initialized with the user's explicit approval on 2026-12-14.
Scope: verified project-wide goals, architecture, package status and shared roadmap. This is not a transcript.

## Project goal

Prefab PHP provides modular, reusable, independent and adaptive PHP building blocks. Applications can start with one package and combine compatible packages for more capability, without adopting a full framework or surrendering application structure. Prefab automates reusable infrastructure plumbing; applications retain explicit business decisions.

## Source of truth

- Repository: [tihloh/prefab-php](https://github.com/tihloh/prefab-php).
- Accepted development branch: `main`.
- Official module source, tests, examples, documentation and unified releases live here.
- Individual `tihloh/prefab-*` repositories are generated distribution mirrors, not independent development sources.
- The package-split workflow is high risk because it force-pushes mirror branches. Do not modify or trigger it without explicit user approval.

## Current map

- [Architecture](topics/architecture.md) — product goals and design invariants.
- [Packages](topics/packages.md) — current modules and mirror status.
- [Chat module](topics/chat.md) — approved direction and unimplemented scope.
- [Roadmap](topics/roadmap.md) — prioritized work through release readiness and ongoing ecosystem maturity.

Last reconciled: 2026-12-14. Verify dated package/CI details against current source before acting.
