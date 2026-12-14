# Prefab PHP project memory

This directory contains project-specific memory and AI collaboration rules for `tihloh/prefab-php`, using the portable format defined by the private general policy repository `tihloh/ai-policy`.

## Activation

- Project memory is enabled on accepted branch `main` by `config.yaml`.
- Synchronization applies only to software-development project threads.
- Checkpoints are best-effort during an active conversation; there is no guaranteed background or session-end sync.
- Global policy remains authoritative for cross-project memory, ownership, privacy, size limits and conflicts.

## Layout

- `config.yaml` — project identity, agent namespaces and opt-in setting.
- `INSTRUCTIONS.md` / `RULES.md` — project workflow and engineering constraints.
- `SYNC.md`, `MEMORY-SIZE.md`, `TOPICS.md` — project application of global memory policies.
- `shared/MEMORY.md` and `shared/topics/` — approved project facts, architecture, package status and roadmap.
- `agents/<agent-id>/` — each agent's own project memory; agents write only within their own namespace by default.

## Public-repository warning

Prefab PHP is public. Everything committed here is publicly readable and versioned. Never store credentials, API keys, tokens, private deployment details, private customer data or unnecessary personal information. Use safe placeholders and keep secrets in an external secret manager.

Start with [agent instructions](../AGENTS.md), then read `INSTRUCTIONS.md` and `RULES.md`. For project goals and next steps, see [shared project memory](shared/MEMORY.md) and the [roadmap](shared/topics/roadmap.md).
