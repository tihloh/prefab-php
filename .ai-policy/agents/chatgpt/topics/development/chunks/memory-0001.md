# ChatGPT development checkpoint — 2026-12-14

Owner: chatgpt. Project: `tihloh/prefab-php`. This is a selective checkpoint, not a transcript.

## Project memory bootstrap

- User explicitly requested project-local AI memory and a roadmap through the Prefab PHP goal.
- Added `.ai-policy/` on accepted `main` with development-thread-only sync enabled.
- Initial shared project memory and roadmap were created with the user's explicit approval. Future shared-memory or policy changes still require scoped user approval.
- The repository is public; never store secrets, credentials, private deployment details or sensitive personal data.

## Source-of-truth decisions

- `tihloh/prefab-php` is the source of truth for official package code, tests, docs and unified releases.
- Official `tihloh/prefab-*` repositories are generated distribution mirrors. Do not develop directly in them.
- `main` is the current active branch. The existing `develop` branch has an older package layout and is not assumed current.
- `.github/workflows/split-packages.yml` force-pushes generated mirror `main` branches. Never modify or trigger it, create release tags, publish or force-update mirrors without explicit user approval.

## Prefab AI audit — 2026-12-11

- The audited `packages/ai` source tree and tests matched the `prefab-ai` mirror at the time of audit.
- The package used the established Prefab AI namespace, targeted PHP 8.1+, had no mandatory runtime dependency, and its standalone PHP 8.1–8.4 CI matrix passed.
- Follow-up items: correct stale release/README statements, align mirror Composer homepage/support metadata, and decide how mirror CI should be maintained without losing source-of-truth discipline.
- Treat these as dated audit findings; re-check the current mirror and CI before changes.

## Prefab Chat direction

- The user corrected the architecture: Chat is a module inside Prefab PHP, and must follow Prefab PHP rules.
- Planned source path is `packages/chat`; `tihloh/prefab-chat` is only a distribution mirror. On 2026-12-14 the monorepo had no `packages/chat`, and the mirror had only an empty/near-empty README.
- The initial PortalX use case requested a responsive floating chat bubble rather than a modal or dedicated page, image upload support and optional AI support.
- Do not treat candidate classes, storage schema or transport decisions as finalized. Design them against current Prefab APIs before implementation.

## CI finding — 2026-12-14

- Prefab CI on commit `c9dbb9eb97c8afb3afd7fca2eda60abb15bf691f` failed only the `auth-server` Composer-install jobs for PHP 8.1. Composer resolves `lcobucci/jwt ^5.0` to versions requiring PHP 8.2+ (5.7.0 requires PHP 8.4+).
- The parent commit `52f749dce443f20e5390834471f613f9d01086ea` already failed the same `auth-server-smoke` Composer-install step, confirming this predates the memory commit. AI smoke and all other jobs in the latest run passed.
- No application/package source was changed during the memory bootstrap. Track the compatibility decision in the shared roadmap.
