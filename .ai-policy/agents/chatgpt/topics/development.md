# Development — ChatGPT Prefab PHP project memory

Owner: chatgpt.
Scope: project-specific working notes and verified checkpoints.

## Active notes

- The current CI baseline also has a pre-existing `auth-server` PHP 8.1 Composer resolution failure; see [package status](../../../shared/topics/packages.md) and the detailed [roadmap](../../../shared/topics/roadmap.md).
- Work only in `tihloh/prefab-php` for official package source; package repositories are generated mirrors.
- The 2026-12-11 Prefab AI audit found the source and mirror aligned with the monorepo architecture; remaining mirror/documentation alignment is tracked in [shared package status](../../../shared/topics/packages.md).
- Prefab Chat is planned for `packages/chat`, not direct development in `prefab-chat`. The PortalX goal now explicitly includes customer support through Prefab Chat with an optional Prefab AI bot; the bot must reply through the same persisted conversation, while the host application controls identity, tenant scope, knowledge access, tools and business actions. See the [shared Chat topic](../../../shared/topics/chat.md) and [detailed roadmap](../../../shared/topics/roadmap/chunks/memory-0001.md).
- The split workflow force-pushes mirror branches. Never modify or trigger it without explicit user approval.

## Checkpoints

- [2026-12-14 initial project-memory bootstrap and source audit](development/chunks/memory-0001.md).
- [2026-12-14 customer Chat + AI bot goal added to shared project memory and roadmap](../../../shared/topics/chat.md).

- [2026-12-15 — Restore grouped permissions, organizations and related API compatibility](development/chunks/memory-0002.md).
