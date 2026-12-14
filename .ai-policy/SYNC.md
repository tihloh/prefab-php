# Prefab PHP project memory synchronization

This file applies the global `tihloh/ai-policy/SYNC.md` to this repository. Follow the current global policy if it changes; this file is not a separate sync engine.

## Activation and scope

- Project synchronization is enabled by `.ai-policy/config.yaml` on accepted branch `main`.
- Sync only in software-development threads: architecture, implementation, code review, testing, docs, release maintenance and explicit project-memory requests.
- Do not sync casual conversations, unrelated personal questions, full transcripts or routine status chatter.
- If working from a branch that lacks this accepted configuration, or if the flag is disabled, do not write project memory.

## Checkpointing

- Store project-specific architecture, decisions, verified implementation status and roadmap progress here.
- Store durable cross-project conventions in the agent's own namespace in `tihloh/ai-policy`; do not duplicate Prefab project details there.
- Write only to the authenticated agent's own project namespace by default.
- Shared project memory and project policy files require explicit user authorization. Record approval and provenance for material shared changes.
- Before each write, check duplicates, conflicts, secrets, size limits and current blob SHAs. Stage related chunk/index changes together and verify the commit.
- Checkpoint during the active thread when a meaningful milestone is reached. No guaranteed background or session-end synchronization exists.

## Public data

All committed project memory is public with this repository. Never store secrets, credentials, private deployment details, private customer data or unnecessary sensitive personal information.
