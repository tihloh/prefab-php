# ChatGPT — Prefab PHP project memory

Owner: `chatgpt` (all authorized ChatGPT accounts).
Scope: ChatGPT's own project-specific working memory for `tihloh/prefab-php`.

## Current state

- 2026-12-14 — Project memory initialized on accepted branch `main`; development-thread sync is enabled in `config.yaml`.
- Shared project facts and the approved roadmap live in [shared memory](../../shared/MEMORY.md).
- Read the [ChatGPT topic index](topics/INDEX.md) and only the relevant topic/chunk.
- Other agents may read this namespace when relevant, but only ChatGPT writes here by default.

## Current task pointers

- [Development notes](topics/development.md) — source-of-truth, Prefab AI audit, planned Chat module and release safety.
- [Global ChatGPT memory](https://github.com/tihloh/ai-policy/blob/main/agents/chatgpt/MEMORY.md) contains cross-project preferences and project pointers; keep Prefab-specific details here.

- **2026-12-14 — Initial Chat foundation committed:** `ff329daf217376a5d89eb9f31fbcf41f9cd7b729` adds `packages/chat` with manager, store contract, request-local fixture adapter, membership checks, message retry deduplication, read cursors, attachment references, docs and smoke tests. Persistent storage, transport, UI, AI integration, CI coverage and runtime verification remain pending. No mirror publishing.

- **2026-12-28 — Audit snapshot API:** Ported historical actor/subject labels, allowlisted before/after snapshots and reference labels from the distribution mirror back into canonical `packages/logs` (same original source). Existing CI audit smoke invokes the new snapshot regression with installed dependencies. Releases must use the monorepo unified split process; no independent mirror publishing.
