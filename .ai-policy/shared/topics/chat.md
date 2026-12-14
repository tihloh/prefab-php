# Prefab Chat — planned module

Status: planned; package implementation not started in the monorepo as of 2026-12-14.
Source: user direction in December 10–11, 2026 development conversations and repository inspection.

## Confirmed direction

- Chat is a module within `tihloh/prefab-php`, not an independently developed project.
- Source belongs in `prefab-php/packages/chat`; `tihloh/prefab-chat` is only the future distribution mirror.
- It must follow Prefab PHP's framework-independent, modular, reusable and optional-integration rules.
- The initial PortalX use case calls for a responsive floating chat button/bubble, not a modal or dedicated page. Image upload and optional AI support were also requested.

## Candidate responsibilities

- Conversations, participants and messages.
- Persistent storage through pluggable store contracts/adapters.
- Read/unread state and counts.
- Attachment metadata and message-to-file references.

## Integration boundaries

- Use Prefab Input for upload validation and Prefab Files for storage where their current APIs fit.
- Keep Prefab Live optional; do not claim real-time delivery without a real transport.
- Keep Prefab AI optional; chat must work without an AI provider.
- Auth, Users and Permissions may integrate, but the host application owns identity mapping, authorization, tenancy and retention.
- Notifications may be an optional alert integration. Messaging remains for outbound communications, not persisted conversations.
- Keep the core engine useful without a UI; a floating widget is an optional presentation layer.

## Before implementation

The monorepo location and architectural rule are confirmed. Public API, schema, transport, upload lifecycle, UI contract and tests remain to be designed against current Prefab APIs. Treat this as planned, not implemented. Do not edit the mirror or split workflow during design.
