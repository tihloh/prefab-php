# Prefab PHP project topic memory

Follow the canonical topic policy in `tihloh/ai-policy/TOPICS.md`.

- Shared project topics live under `shared/topics/`; changes require explicit user approval and provenance.
- Each agent's working topics live under `agents/<agent-id>/topics/`; write only within the authenticated agent's namespace.
- Use stable lowercase kebab-case topic names and meaningful indexes/summaries.
- Read the topic index first, then only one or two relevant summaries/chunks initially.
- Deduplicate before writing. Update indexes only when discovery links or summaries materially change.
- Keep indexes and summaries at or below 4,096 UTF-8 bytes; rotate chunks before 6,144 bytes and never exceed 8,192 bytes.
- Use SHA-checked writes, reconcile concurrent changes and verify commits.
