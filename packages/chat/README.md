# Prefab Chat

Development-stage, framework-independent chat domain for PHP 8.1+. No AI provider, UI framework or database is required for the fixture adapter.

## Development installation

Use a Composer path repository pointing to this monorepo's packages/chat directory and require tihloh/prefab-chat:dev-main. No published release is implied.

~~~php
use Tihloh\Prefab\Chat\ChatManager;
use Tihloh\Prefab\Chat\Stores\InMemoryChatStore;

$chat = new ChatManager(new InMemoryChatStore());
$thread = $chat->create([
    ['id' => 'customer:1', 'role' => 'human'],
    ['id' => 'bot:help', 'role' => 'bot'],
]);
$chat->send($thread, 'customer:1', 'Help please', 'request-1');
$messages = $chat->history($thread, 'bot:help');
~~~

The in-memory adapter is request-local and for fixtures only. Implement ChatStoreInterface for persistent storage; writes, idempotency and read cursor updates must be atomic. Message IDs are positive sequential integers per conversation. History returns ascending messages strictly after the cursor. Duplicate sender/request ID pairs return the original message only for identical payloads. Unread excludes the actor's own messages.

The host authenticates actors, authorizes conversation creation and tenant access, validates attachment ownership, and owns retention and transport. Never accept a claimed actor ID from a browser as proof of identity. Attachment references are opaque identifiers, not URLs or filesystem paths. Render message bodies as escaped text.

Prefab AI is optional; host code may generate a reply and send it as a bot participant. No automatic AI calls, persistent adapter, participant mutation, UI, polling transport, attachment upload or escalation policy is implemented yet.

## Tests

Run php tests/smoke.php from this package. No credentials or external services required.
