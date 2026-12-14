# Prefab Chat — planned module

Status: planned; package implementation not started in the monorepo as of 2026-12-14.
Source: user direction in December 10–14, 2026 development conversations and repository inspection.

## Confirmed direction

- Chat is a module within `tihloh/prefab-php`, not an independently developed project.
- Source belongs in `prefab-php/packages/chat`; `tihloh/prefab-chat` is only the future distribution mirror.
- It must follow Prefab PHP's framework-independent, modular, reusable and optional-integration rules.
- The initial PortalX use case calls for a responsive floating chat button/bubble, not a modal or dedicated page. Image upload and optional AI support were also requested.
- A key product goal is a customer-facing support chat where customers can converse with an AI bot, using Prefab Chat for the conversation layer and Prefab AI for optional AI capabilities.

## Customer chat + AI bot goal

Deliver an integrated customer-support experience without merging the responsibilities of the two packages:

- **Prefab Chat owns the chat domain:** conversations, participants, messages, persistence, history, read/unread state, attachment references and the APIs/events needed to display and operate a chat.
- **Prefab AI owns AI capabilities:** provider-agnostic AI requests, model/provider configuration and supported prompt/context/response capabilities. It must remain independently useful outside Chat.
- **The host application owns orchestration and business authority:** customer identity, tenant/store scope, authorization, business rules, approved knowledge sources, prompt policy, allowed tools/actions, escalation policy, privacy/consent and retention.
- The AI bot should appear as a distinct participant/agent in the conversation. Its replies must be persisted and delivered through Prefab Chat rather than through a separate parallel chat history.
- The integration must be optional. A chat installation without Prefab AI, without provider credentials or with AI disabled must continue to work normally.
- The customer-facing PortalX presentation should use a responsive floating chat button and bubble, not a modal or a dedicated chat page.

### Intended message flow

1. Prefab Chat receives and persists the customer's message.
2. A host-owned integration/orchestrator selects the permitted conversation context and invokes Prefab AI.
3. The host applies its own authorization, tenant boundaries, knowledge access and tool/action policy before any context or action is exposed to the AI.
4. The generated response is validated and saved through Prefab Chat as a message from the bot participant.
5. The customer receives the bot reply through the configured chat transport/widget. If AI is unavailable, the conversation remains usable and can fall back to a human agent or a clear unavailable response.

Do not let the AI access arbitrary application data or execute unrestricted business actions. Any tools must be explicitly registered, scoped and authorized by the host application. Side-effecting actions need host-defined safeguards.

### Candidate responsibilities

- Conversations, participants and messages.
- Persistent storage through pluggable store contracts/adapters.
- Read/unread state and counts.
- Attachment metadata and message-to-file references.
- Bot participant representation and the extension points needed for host-managed bot replies and human handoff.

## Integration boundaries

- Use Prefab Input for upload validation and Prefab Files for storage where their current APIs fit.
- Keep Prefab Live optional; do not claim real-time delivery without a real transport.
- Keep Prefab AI optional; Chat must work without an AI provider, and Prefab AI must not become a required dependency of the Chat core.
- Auth, Users and Permissions may integrate, but the host application owns identity mapping, authorization, tenancy and retention.
- Notifications may be an optional alert integration. Messaging remains for outbound communications, not persisted conversations.
- Keep the core engine useful without a UI; a floating widget is an optional presentation layer.
- Image upload may be supported through the existing file/input integrations. Image understanding by the bot is a separate optional capability and must be verified against the actual AI provider/API before being promised.

## Before implementation

The monorepo location and architectural rule are confirmed. Public APIs, schema, transport, upload lifecycle, UI contract, bot orchestration contract and tests remain to be designed against current Prefab APIs. Treat this as planned, not implemented. Do not edit the mirror or split workflow during design.
