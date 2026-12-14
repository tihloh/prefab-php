# Project memory size and rotation

Use the canonical limits from `tihloh/ai-policy/MEMORY-SIZE.md` (currently v1.1):

- Each `MEMORY.md` entrypoint and topic index/summary: at most 4,096 UTF-8 bytes.
- Rotate an active detail chunk before it exceeds the 6,144-byte target.
- Each detail chunk: hard maximum 8,192 UTF-8 bytes.
- Create chunks only when needed; never overwrite historical chunks to continue writing.
- Preserve links from the owning memory entrypoint/index.
- Re-fetch current files and compare blob SHAs before updates; reconcile conflicts rather than force-overwriting.

If the global policy changes, follow its current values.
