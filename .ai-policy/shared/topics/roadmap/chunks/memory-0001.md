# Prefab PHP roadmap — detailed work items

Last reconciled: 2026-12-14. This is a working checklist, not an authorization to publish or deploy.

## P0 — Project memory bootstrap

- [x] Add project-local AI Policy config and development-only opt-in on `main`.
- [x] Add project instructions, engineering rules, shared memory and roadmap.
- [x] Add repository bootstrap instructions and optional ai-policy skill mirrors.
- [x] Check project config YAML, memory byte limits and byte-identical skill mirrors.
- [ ] Run the official memory validator/tests in a local checkout.

## P1 — Documentation and source-of-truth alignment (next)

- [ ] Update `docs/packagist-release.md`: AI is an existing package/mirror, not pending or empty.
- [ ] Reconcile package lists/diagrams with `packages/` and the current split-workflow matrix.
- [ ] Re-audit `prefab-ai` README, Composer metadata, tags and CI ownership; keep source changes in `packages/ai`.
- [ ] Decide whether mirror CI belongs inside each package subtree or is handled only by monorepo CI.
- [ ] Keep `prefab-chat` empty until `packages/chat` exists and is ready.

## P2 — Package quality and interoperability

- [ ] Resolve the pre-existing `auth-server` PHP 8.1 CI failure: Composer resolves `lcobucci/jwt ^5.0` to releases requiring PHP 8.2+ (5.7.0 requires PHP 8.4+). The same failure occurred on the parent commit before the memory update. Decide on a PHP 8.1-compatible dependency constraint or a documented PHP baseline/matrix change, then add regression coverage.

- [ ] Audit each package's API boundaries, PHP baseline, Composer requirements/suggestions, tests and installation docs.
- [ ] Verify Core reuse and optional integrations; test both presence and absence of optional modules.
- [ ] Strengthen cross-package tests for supported integration paths and failures.
- [ ] Verify examples and tutorial against released APIs.
- [ ] Run the full PHP compatibility/CI matrix and resolve failures before release.

## P3 — Prefab Chat

- [ ] Confirm scope, public API, storage contracts/schema, upload lifecycle, refresh/transport and UI boundary.
- [ ] Implement only in `packages/chat`, following package conventions and tests.
- [ ] Keep Input, Files, Live, AI, Auth/Users/Permissions and Notifications optional unless a core requirement proves otherwise.
- [ ] Add deterministic/integration tests, examples, README and docs.
- [ ] Add Chat to root catalog, Composer/CI validation and release documentation.
- [ ] Publish the mirror only after tests pass and the user explicitly approves.

## P4 — Release and distribution

- [ ] Verify each target mirror, access and subtree match.
- [ ] Review split workflow, token scope and force-push impact.
- [ ] Obtain explicit approval before changing or triggering the split workflow, creating tags, publishing or force-updating mirrors.
- [ ] Require green CI, Composer validation, package/integration tests and current docs.
- [ ] Publish one unified Prefab version from the monorepo; verify every mirror and Packagist listing.

## P5 — Ongoing maturity

- [ ] Keep API docs, examples, setup/update instructions and tutorial aligned with released behavior.
- [ ] Track compatibility, deprecations and migration paths; document breaking changes.
- [ ] Revisit module boundaries only when real duplication or integration gaps are demonstrated.
- [ ] Reassess the separate Rate Limiter's location only if the user wants a monorepo move.

## Definition of done

Every official module has a clear responsibility, compatible standalone API, accurate Composer metadata, supported PHP baseline, deterministic tests and usable installation docs. Supported integrations are tested. CI and docs agree with the package inventory. All official mirrors match monorepo subtrees and receive one unified release version. The user approves any release, mirror force-push or split-workflow operation.
