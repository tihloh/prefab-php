---
name: prefab-application-services
description: Add audit logs, external email or SMS, internal notifications, background execution and request throttling to Prefab PHP websites; review cross-module integrations and operational reliability.
---

# Prefab Application Services

1. Inspect installed package versions, existing manager configuration, database/storage and infrastructure. Use Logs for structured activity, Notifications for internal inbox/bell notices, Messaging for external delivery, Background for bounded immediate work, and Rate Limiter for supported throttling.
2. Record only necessary changed fields, actor/subject and event time; redact secrets and sensitive values. Use documented automatic audit integrations when present; keep business notification and delivery decisions explicit.
3. Persist internal notifications with a supported durable store for normal web requests; scope reads, unread counts and mutations to the authorized recipient. Keep external delivery separate, validate recipients and use supported channels/transports. Handle delivery results without treating an accepted handoff as delivered.
4. Use Background for immediate durable handoff with bounded workers and backpressure, not delayed scheduling or priorities. Verify supported handler registration and retry semantics. Make retried side effects idempotent; document worker supervision and failure recovery.
5. Apply Rate Limiter at the correct request boundary and choose keys, thresholds and retry behavior intentionally. Check the separate package's current storage and window support; do not assume distributed counters or automatic middleware wiring.
6. Verify optional extensions against installed versions, especially notify(), email() and audit(). Test standalone behavior, integration with/without optional providers, duplicate delivery, unauthorized access, retry and capacity failure. Document actual operational requirements.

References: [Logs](https://github.com/tihloh/prefab-php/tree/main/packages/logs), [Notifications](https://github.com/tihloh/prefab-php/tree/main/packages/notifications), [Messaging](https://github.com/tihloh/prefab-php/tree/main/packages/messaging), [Background](https://github.com/tihloh/prefab-php/tree/main/packages/background), [Rate Limiter](https://github.com/tihloh/prefab-rate-limiter), [Fluent Extensions](https://github.com/tihloh/prefab-php/blob/main/docs/fluent-extensions.md).
