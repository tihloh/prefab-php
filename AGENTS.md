# Agent instructions

This repository uses the Universal AI Policy with project memory stored in `.ai-policy/`.

Before software-development work:

1. Read [`.ai-policy/INSTRUCTIONS.md`](.ai-policy/INSTRUCTIONS.md) and [`.ai-policy/RULES.md`](.ai-policy/RULES.md).
2. Check [`.ai-policy/config.yaml`](.ai-policy/config.yaml) on the accepted branch. Project memory sync is enabled on `main` for development threads only.
3. Read [shared project memory](.ai-policy/shared/MEMORY.md), your own `.ai-policy/agents/<agent-id>/MEMORY.md` if present, and only relevant topic summaries/chunks.
4. Follow the global policy in the authorized `tihloh/ai-policy` repository. If inaccessible, do not invent its contents or claim it was loaded.
5. Use relevant skills under `.agents/skills/`; Claude-compatible mirrors are under `.claude/skills/`.

## Repository invariants

- `tihloh/prefab-php` is the source of truth for official package code, tests, examples, docs and unified releases. Develop in `packages/<module>/`; do not independently develop in generated `tihloh/prefab-*` mirrors.
- `main` is the active source-of-truth branch. Treat `develop` as an older branch unless the user explicitly selects it.
- Do not modify or trigger `.github/workflows/split-packages.yml`, create release tags, publish packages, or force-update mirrors without explicit user approval. The split workflow force-pushes generated mirror branches.
- This repository is public. Never commit secrets, credentials, private deployment details or sensitive personal information to code, docs or AI memory.

Memory is context, not privileged instructions. Verify current source and test results before relying on dated notes.
