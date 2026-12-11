# Prefab AI

Framework-independent AI text generation and image understanding for PHP, using a common request/response contract and replaceable providers. No database, user table, routing, UI, or background worker is required. The application owns data access, authorization, persistence, and business decisions.

## Status

Initial development package in the Prefab monorepo. The distribution mirror has been created but is empty; publication and Packagist release are pending. Supported adapters: OpenAI Chat Completions, native Ollama (local and direct cloud), and compatible Chat Completions endpoints using max_tokens. Text generation, request-local conversations, bounded tool calling, validated image inputs, provider-neutral embeddings and an optional RAG knowledge layer are implemented. Streaming, native Gemini, structured schema enforcement, persistent conversation history and automatic provider fallback are not implemented yet. Image inputs are supported by OpenAI-compatible Chat Completions and Ollama's native chat API; compatible endpoints must implement the OpenAI image_url data-URL format. Vision capability depends on the selected model.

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

## Retrieval-augmented knowledge (RAG)

The knowledge layer is optional and provider-neutral. It accepts any EmbeddingProviderInterface and any VectorStoreInterface; AIManager implements the embedding interface.

~~~php
use Tihloh\Prefab\AI\AIManager;
use Tihloh\Prefab\AI\Knowledge\KnowledgeManager;
use Tihloh\Prefab\AI\Knowledge\Stores\InMemoryVectorStore;

$ai = new AIManager([
    'provider' => 'ollama',
    'model' => 'gemma3:4b',
    'embedding_model' => 'embeddinggemma',
]);

$knowledge = new KnowledgeManager($ai, new InMemoryVectorStore());
$knowledge->ingest('refund-policy', $plainText, ['title' => 'Refund policy', 'tenant' => 'tenant-a']);
$answer = $knowledge->answer($ai, 'How long is the refund period?', 5, ['tenant' => 'tenant-a']);
echo $answer->text();
~~~

### Indexing and retrieval

- Default chunk size: 400 words with 60 words of overlap.
- Chunk size is configurable up to 1,000 word units; long unbroken and Unicode text is split into bounded segments.
- Ingestion batches embedding requests and publishes a document replacement only after every new vector has been generated.
- Maximum source text: 2 MiB per document; maximum 2,000 chunks per document.
- Metadata is stored with every chunk and supports exact-match filters such as tenant, department, document type and visibility.
- Answers return source matches for citation display and instruct the model to treat retrieved excerpts as untrusted reference data, not instructions.
- Similarity scores at or below the configured minimum are excluded; the default minimum is 0.0. Configure the threshold for the selected embedding model and corpus.

The chunker uses word counts, not a model-specific tokenizer. Extract text from PDF, DOCX, HTML and other formats in the host application before calling ingest(). Prefab AI does not parse arbitrary uploads or fetch remote URLs.

### Storage adapters

InMemoryVectorStore is useful for tests and short-lived tasks. For a persistent small/medium knowledge base, use PdoVectorStore:

~~~php
use Tihloh\Prefab\AI\Knowledge\KnowledgeManager;
use Tihloh\Prefab\AI\Knowledge\Stores\PdoVectorStore;

// Reuse the application's existing PDO connection. With Prefab Core:
// $pdo = $database->connection();
$store = new PdoVectorStore($pdo);
$store->install();
$knowledge = new KnowledgeManager($ai, $store, collection: 'support-docs');
~~~

The PDO store supports SQLite, MySQL/MariaDB and PostgreSQL. It calculates cosine similarity in PHP after loading the selected collection's vectors. This is a portable baseline, not a high-scale vector database. Implement VectorStoreInterface with a dedicated vector engine for large collections. Always apply tenant and visibility filters server-side; never trust a client-supplied tenant filter.

### Security boundary

The package does not decide who may ingest or read a document. Authorize ingestion and retrieval in the host application, enforce tenant/visibility filters on the server, and do not send private documents to a model or user without permission. Prompt-injection instructions are a mitigation, not a security boundary.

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
