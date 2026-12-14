# Prefab PHP package inventory and status

Status: inventory checked on `main` on 2026-12-14. Re-verify before release or package changes.

## Packages under packages/

The current monorepo contains 16 package directories:

- `core`, `users`, `auth`, `auth-server`
- `permissions`, `logs`, `routes`, `input`
- `live`, `theme`, `background`, `files`
- `image`, `messaging`, `notifications`, `ai`

The root README also lists [Prefab Rate Limiter](https://github.com/tihloh/prefab-rate-limiter) as a separately maintained module outside this monorepo's `packages/` tree.

## Prefab AI

- Development source: `packages/ai`; distribution mirror: [tihloh/prefab-ai](https://github.com/tihloh/prefab-ai).
- The 2026-12-11 audit found mirror source and tests matched the monorepo package; it used the established Prefab AI namespace, targeted PHP 8.1+, had no mandatory runtime dependency, and its standalone PHP 8.1–8.4 CI passed then.
- Follow-up items: reconcile stale README/release documentation, Composer homepage/support metadata and mirror-only CI ownership. Re-check before acting.

## Prefab Chat

- Intended source: `packages/chat`; intended mirror: [tihloh/prefab-chat](https://github.com/tihloh/prefab-chat).
- As checked 2026-12-14, `packages/chat` did not exist. The mirror contained only an empty/near-empty `readme.md`; its description is not evidence of an implementation.
- Do not develop directly in the mirror. Chat must follow this monorepo's architecture and rules.

## CI baseline — 2026-12-14

- The Prefab CI run for the memory/documentation commit failed in `auth-server-smoke` and `Validate auth-server on PHP 8.1` during Composer installation. `packages/auth-server/composer.json` requires `lcobucci/jwt ^5.0`; current available resolutions (5.6.2/5.7.0) no longer support PHP 8.1.
- The parent commit's CI run (48835932086) had the same `auth-server-smoke` Composer failure. This is pre-existing, not caused by the memory update. The AI smoke job and all other jobs in the latest run passed.
- Before release, decide whether to constrain the JWT dependency to a PHP 8.1-compatible version or raise/document the package's PHP baseline and CI matrix. Re-check current Composer metadata and CI before acting.

## Confirmed documentation drift

- Root README lists AI as a development package and the current split-workflow matrix includes `ai`.
- `docs/packagist-release.md` still describes AI as pending/empty. Reconcile this before the next release.
- Treat live source and workflow files as operational truth; recheck this dated snapshot before changes.
