# Prefab AI

Framework-independent AI text generation for PHP, using a common request/response contract and replaceable providers. No database, user table, routing, UI, or background worker is required. The application owns data access, authorization, persistence, and business decisions.

## Status

Initial development package in the Prefab monorepo. The distribution mirror has been created but is empty; publication and Packagist release are pending. Supported adapters: OpenAI Chat Completions, native Ollama (local and direct cloud), and compatible Chat Completions endpoints using max_tokens. Provider and model capability differences are not silently ignored. Streaming, images, native Gemini, embeddings, structured schema enforcement, persistent history and automatic fallback are not implemented yet.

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

## Agents and controlled tools

```php
use Tihloh\Prefab\AI\Tool;

// Resolve identity and authorized data in the application, not from model claims.
$tool = new Tool(
    'get_points',
    'Read the signed-in customer's current points',
    [],
    fn(array $args) => ['points' => $verifiedCustomerPoints],
    fn(array $args): bool => $customerIsVerified
);
$agent = $ai->agent('customer-support')
    ->instructions('Answer support questions. Never invent account balances.')
    ->tools([$tool])
    ->limits(rounds: 3, calls: 8);
echo $agent->ask('How many points do I have?')->text();
```

Agent methods return configured copies; use the returned instance. Each tool requires an explicit authorization callback returning true and a server-owned handler. Arguments are a flat object with required string/integer/number/boolean fields; unknown, missing or incorrectly typed arguments fail closed. No PHP function/class lookup, dynamic SQL, shell execution or implicit tools are provided. The model only requests named functions. Register read-only tools; authorization and domain-specific checks are the application's responsibility. Do not register state-changing handlers unless the application independently enforces approval and idempotency. A tool batch is not a transaction: a later denial/failure does not undo an earlier handler. Tool execution is synchronous; limits cap model rounds and calls, not arbitrary application callback runtime. Use a bounded worker and appropriate provider timeout for long-running requests.

Native tool calling works with tool-capable OpenAI Chat Completions, Ollama and compatible models. Provider support varies, and reasoning-model-specific transcript features are not yet supported. Agent::chat accepts application-selected user/assistant text history only. The internal tool transcript is request-local. Response usage aggregates all model rounds, retaining null for unknown counts. Failures stop the run rather than retrying tools automatically.

## Extending and integrating

Implement Contracts/ProviderInterface::generate(Request): Response or inject Contracts/TransportInterface to test or replace HTTP. The default cURL transport bounds request size, response size, connection and total request time, verifies TLS, and does not follow redirects or expose provider response bodies in errors. ProviderException exposes HTTP status and retryable guidance, but the application decides whether and when to retry. Application logs must redact keys, prompts and customer records. Disable exception argument logging in production (zend.exception_ignore_args=1), particularly on PHP 8.1. PHP 8.2+ additionally redacts sensitive annotated arguments. Do not dump provider objects.

Prefab Background can optionally dispatch AI work through a registered application handler; no worker is started by this package. Use Prefab Files/Image for attachments, and application-specific permissions for future tools. Never give generated text unrestricted database/command access. For PortalX, keep verified identity, conversation ownership, admin takeover, attachments, and all voucher/points/payment rules in PortalX. No automatic messages or external requests are issued merely by installing the package.

## Tests

```bash
php tests/tools.php # includes smoke.php
```

Fixture tests are provided for request mapping, usage, history, failed turns and validation without provider access. PHP 8.4.24 CLI lint and both fixture suites passed on 2026-12-11 using source/test files verified against Git blob hashes, including duplicate-call rejection, batch validation and zero-argument schemas. Live provider credentials, PHP 8.1 runtime and release pipeline remain unverified. Run both suites again before release. Live calls require a separately configured provider and may incur charges.

Provider reference: https://developers.openai.com/api/reference/resources/chat ; https://docs.ollama.com/api/chat ; https://docs.ollama.com/api/authentication
