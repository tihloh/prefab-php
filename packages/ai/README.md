# Prefab AI

Framework-independent AI text generation for PHP, using a common request/response contract and replaceable providers. No database, user table, routing, UI, or background worker is required. The application owns data access, authorization, persistence, and business decisions.

## Status

Initial development package in the Prefab monorepo. Distribution mirror and Packagist release are pending. Supported adapters: OpenAI Chat Completions, native Ollama (local and direct cloud), and compatible Chat Completions endpoints using max_tokens. Provider and model capability differences are not silently ignored. Streaming, images, native Gemini, embeddings, structured schema enforcement, tool orchestration, persistent history, agents and automatic fallback are not implemented yet.

## Install during development

Add a Composer path repository pointing at this monorepo's packages/ai directory and require tihloh/prefab-ai:dev-main. Once the official mirror and unified Prefab release are published, use composer require tihloh/prefab-ai instead. PHP 8.1+ is required, with ext-curl for the default transport.

## Usage

```php
use Tihloh\Prefab\AI\AIManager;

$ai = new AIManager([
    'provider' => 'ollama',
    'model' => getenv('AI_MODEL'),
    'max_output_tokens' => 512,
    'timeout' => 60,
]);

echo $ai->ask('Summarize this text.')->text();
```

With Prefab Core installed, load configuration from prefab_env() instead of hardcoding values. Provider choices:

| provider | Default endpoint | Credentials |
| --- | --- | --- |
| openai | https://api.openai.com/v1/chat/completions | Required |
| ollama | http://127.0.0.1:11434/api/chat | None for local Ollama |
| ollama-cloud | https://ollama.com/api/chat | Required |
| compatible | Explicit complete endpoint | Provider-dependent |

Set endpoint in trusted server configuration for a custom endpoint; never pass a customer-supplied URL, credential or model. HTTP outside loopback requires explicit allow_http=true, and credentials always require HTTPS. No automatic redirects, retries or provider fallback. Set timeout and connect_timeout (seconds); avoid setting temperature for models which do not support it.

## Conversation

```php
$conversation = $ai->conversation('You are a concise support assistant.');
$conversation->ask('My voucher is not working.');
$reply = $conversation->ask('What should I check next?');
echo $reply->text();
$history = $conversation->messages();
```

Conversation state is request-local. Use chat($messages) to send authorized history from the application's own storage. Do not copy private user data into a shared conversation or persist it implicitly. Failed requests do not change in-memory conversation history. Context is bounded to 200 messages and 512 KiB of text per request; applications must select or summarize longer histories. Response exposes content, provider, model, optional inputTokens/outputTokens and finishReason; totalTokens() returns null when usage is unknown.

## Extending and integrating

Implement Contracts/ProviderInterface::generate(Request): Response or inject Contracts/TransportInterface to test or replace HTTP. The default cURL transport bounds request size, response size, connection and total request time, verifies TLS, and does not follow redirects or expose provider response bodies in errors. ProviderException exposes HTTP status and retryable guidance, but the application decides whether and when to retry. Application logs must redact keys, prompts and customer records. Disable exception argument logging in production (zend.exception_ignore_args=1), particularly on PHP 8.1. PHP 8.2+ additionally redacts sensitive annotated arguments. Do not dump provider objects.

Prefab Background can optionally dispatch AI work through a registered application handler; no worker is started by this package. Use Prefab Files/Image for attachments, and application-specific permissions for future tools. Never give generated text unrestricted database/command access. For PortalX, keep verified identity, conversation ownership, admin takeover, attachments, and all voucher/points/payment rules in PortalX. No automatic messages or external requests are issued merely by installing the package.

## Tests

```bash
php tests/smoke.php
```

Fixture tests are provided for request mapping, usage, history, failed turns and validation without provider access. Initial source review completed; local PHP execution against the exact repository files was blocked by unavailable GitHub network access. Run the smoke test and PHP lint before release. Live calls require a separately configured provider and may incur charges.

Provider reference: https://developers.openai.com/api/reference/resources/chat ; https://docs.ollama.com/api/chat ; https://docs.ollama.com/api/authentication
