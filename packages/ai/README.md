# Prefab AI

Framework-independent AI text generation and image understanding for PHP, using a common request/response contract and replaceable providers. No database, user table, routing, UI, or background worker is required. The application owns data access, authorization, persistence, and business decisions.

## Status

Initial development package in the Prefab monorepo. The distribution mirror has been created but is empty; publication and Packagist release are pending. Supported adapters: OpenAI Chat Completions, native Ollama (local and direct cloud), and compatible Chat Completions endpoints using max_tokens. Text generation, request-local conversations, bounded tool calling, validated image inputs and provider-neutral embeddings are implemented. Streaming, native Gemini, structured schema enforcement, persistent history and automatic fallback are not implemented yet. Image inputs are supported by OpenAI-compatible Chat Completions and Ollama's native chat API; compatible endpoints must implement the OpenAI image_url data-URL format. Vision capability depends on the selected model.

## Install during development

Add a Composer path repository pointing at this monorepo's packages/ai directory and require tihloh/prefab-ai:dev-main. Once the official mirror and unified Prefab release are published, use composer require tihloh/prefab-ai instead. PHP 8.1+ is required, with ext-curl for the default transport and ext-fileinfo for image validation.

## Text usage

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

## Image understanding

Create image inputs from a trusted local upload path or already-read bytes. The module validates the actual MIME type and accepts JPEG, PNG and WebP only. Each image is limited to 10 MiB; each request accepts at most four images and 20 MiB total image bytes. The caller remains responsible for upload authorization, storage, malware policy, and image resizing/compression.

```php
use Tihloh\Prefab\AI\AIManager;
use Tihloh\Prefab\AI\Image;

$image = Image::fromFile($trustedUploadedFilePath);
$response = $ai->askWithImages(
    'Describe this screenshot and identify the visible error.',
    [$image],
    'Analyze images carefully. Do not assume information that is not visible.'
);

echo $response->text();
```

Images are sent as provider-native base64 data (OpenAI-compatible image_url data URI; Ollama images array). No external image URL is fetched by the package. Do not pass user-controlled remote URLs or filesystem paths. The model must support vision; text-only models may reject the request. Image payloads increase memory use and provider cost. Do not log image bytes, prompts, customer data or provider credentials.

## Provider configuration

| provider | Chat endpoint | Embedding endpoint |
| --- | --- | --- |
| openai | https://api.openai.com/v1/chat/completions | https://api.openai.com/v1/embeddings |
| ollama | http://127.0.0.1:11434/api/chat | http://127.0.0.1:11434/api/embed |
| ollama-cloud | https://ollama.com/api/chat | https://ollama.com/api/embed |
| compatible | Explicit complete URL | Explicit complete URL |

Set endpoint in trusted server configuration for a custom endpoint; never pass a customer-supplied URL, credential or model. HTTP outside loopback requires explicit allow_http=true, and credentials always require HTTPS. No automatic redirects, retries or provider fallback. Set timeout and connect_timeout (seconds); avoid setting temperature for models which do not support it.

## Embeddings

Configure a separate embedding model. Chat and embedding models do not need to be the same:

~~~php
$ai = new AIManager([
    'provider' => 'openai',
    'api_key' => getenv('OPENAI_API_KEY'),
    'model' => 'gpt-4.1-mini',
    'embedding_model' => 'text-embedding-3-small',
]);

$embedded = $ai->embed(['First passage to index.', 'Second passage to index.']);
$vector = $embedded->vectors[0];
~~~

OpenAI uses the /v1/embeddings endpoint and returns vectors in input order. Ollama uses the current /api/embed endpoint with batched input and truncate=false. Compatible providers must expose the OpenAI embeddings response format and have an explicit embedding_endpoint configured. embedding_provider, embedding_api_key, embedding_endpoint and embedding_dimensions can override the chat provider settings. Keep the embedding model consistent for document indexing and query embedding.

## Conversation and agents

Conversation state is request-local. Use chat($messages) to send authorized history from the application's own storage. Do not copy private user data into a shared conversation or persist it implicitly. Failed requests do not change in-memory conversation history. Context is bounded to 200 messages and 512 KiB of text per request. Agent tool handlers must be server-owned, explicitly authorized, bounded and synchronous. Never expose arbitrary PHP, SQL or shell execution.

## Tests

Run php tests/tools.php and php tests/images.php. Fixture tests require no provider credentials or network. Live provider calls require separately configured credentials and may incur charges. PHP 8.4.24 was the last recorded verified runtime; run both suites on PHP 8.1+ before release.
