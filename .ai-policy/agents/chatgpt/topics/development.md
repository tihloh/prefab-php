# Development — ChatGPT Prefab PHP project memory

Owner: chatgpt.
Scope: project-specific working notes and verified checkpoints.

## Active notes

- The current CI baseline also has a pre-existing `auth-server` PHP 8.1 Composer resolution failure; see [package status](../../../shared/topics/packages.md) and the detailed [roadmap](../../../shared/topics/roadmap.md).
- Work only in `tihloh/prefab-php` for official package source; package repositories are generated mirrors.
- The 2026-12-11 Prefab AI audit found the implementation aligned with the monorepo architecture; remaining mirror/documentation alignment is tracked in [shared package status](../../../shared/topics/packages.md).
- Prefab Chat is planned for `packages/chat`, not direct development in `prefab-chat`; scope and APIs still need design. See [shared Chat topic](../../../shared/topics/chat.md).
- The split workflow force-pushes mirror branches. Never modify or trigger it without explicit user approval.

## Checkpoints

- [2026-12-14 initial project-memory bootstrap and source audit](development/chunks/memory-0001.md).
