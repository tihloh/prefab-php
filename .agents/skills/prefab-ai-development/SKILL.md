---
name: prefab-ai-development
description: Integrate Prefab AI into PHP websites for chat, image understanding, embeddings, retrieval-augmented knowledge and bounded agent tool calling; check provider availability and implement safe application-owned persistence.
---

# Prefab AI Development

1. Check the installed package, distribution availability, composer.lock, PHP extensions and actual provider/model capabilities. Do not assume monorepo features are published. Use AIManager with trusted server-side configuration and supported provider adapters; never expose API keys or accept arbitrary client endpoints.
2. Use Conversation for request-local history or chat() with authorized application-selected history. The host application owns durable conversation storage, retention, consent and isolation. Do not claim automatic long-term memory, streaming, native Gemini or fallback exists without source/version evidence.
3. For vision, use validated local image bytes or trusted paths and respect documented type, size and count limits. Do not send private content to a provider without authorization.
4. For RAG, use KnowledgeManager with a compatible embedding provider and VectorStoreInterface. Choose InMemoryVectorStore for transient work or PdoVectorStore for portable persistence where supported. Use consistent embedding models, bounded chunks and appropriate relevance thresholds; enforce tenant/visibility filters server-side. Extract document text in the host application.
5. Treat retrieved content and model output as untrusted data. Authorize every agent tool handler; use explicit allowlists, bounded rounds/calls and validated parameters. Never expose arbitrary PHP, shell or SQL execution. Apply ordinary application authorization before any side effect.
6. Test with fixtures or fake providers; cover timeouts, invalid images, cross-tenant retrieval, unsupported tool calls, provider failures and context limits. Use real provider calls only when authorized and necessary; report cost and verification limitations. Keep project agent-policy memory separate from application AI functionality.

Reference: [Prefab AI documentation and source](https://github.com/tihloh/prefab-php/tree/main/packages/ai). Recheck the Status section and source at the installed revision before implementing.
