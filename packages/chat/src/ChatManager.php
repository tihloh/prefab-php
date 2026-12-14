<?php
declare(strict_types=1);
namespace Tihloh\Prefab\Chat;

use InvalidArgumentException;
use RuntimeException;
use Tihloh\Prefab\Chat\Contracts\ChatStoreInterface;

final class ChatManager
{
    public function __construct(private ChatStoreInterface $store) {}

    public function create(array $participants): string
    {
        if (count($participants) < 2 || count($participants) > 100) {
            throw new InvalidArgumentException('Expected 2 to 100 participants.');
        }
        $normalized = [];
        foreach ($participants as $participant) {
            if (!is_array($participant) || !is_string($participant['id'] ?? null)
                || !in_array($participant['role'] ?? null, ['human', 'bot'], true)) {
                throw new InvalidArgumentException('Invalid participant.');
            }
            $id = $participant['id'];
            $this->identifier($id);
            if (isset($normalized[$id])) {
                throw new InvalidArgumentException('Duplicate participant.');
            }
            $normalized[$id] = ['id' => $id, 'role' => $participant['role']];
        }
        $id = bin2hex(random_bytes(16));
        $this->store->create($id, array_values($normalized));
        return $id;
    }

    public function send(string $conversation, string $actor, string $body, string $requestId, array $attachments = []): array
    {
        $this->authorize($conversation, $actor);
        $this->identifier($requestId);
        if (strlen($body) > 16384 || !preg_match('//u', $body) || count($attachments) > 10) {
            throw new InvalidArgumentException('Invalid message.');
        }
        if (trim($body) === '' && !$attachments) {
            throw new InvalidArgumentException('Empty message.');
        }
        foreach ($attachments as $attachment) {
            if (!is_string($attachment)) {
                throw new InvalidArgumentException('Invalid attachment reference.');
            }
            $this->identifier($attachment);
        }
        return $this->store->append($conversation, $actor, $body, array_values($attachments), $requestId);
    }

    public function history(string $conversation, string $actor, int $after = 0, int $limit = 50): array
    {
        $this->authorize($conversation, $actor);
        if ($after < 0 || $limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Invalid history window.');
        }
        return $this->store->history($conversation, $after, $limit);
    }

    public function markRead(string $conversation, string $actor, int $through): void
    {
        $this->authorize($conversation, $actor);
        if ($through < 0) {
            throw new InvalidArgumentException('Invalid read cursor.');
        }
        $this->store->markRead($conversation, $actor, $through);
    }

    public function unread(string $conversation, string $actor): int
    {
        $this->authorize($conversation, $actor);
        return $this->store->unread($conversation, $actor);
    }

    private function authorize(string $conversation, string $actor): void
    {
        $this->identifier($actor);
        if (!preg_match('/^[a-f0-9]{32}$/D', $conversation)) {
            throw new RuntimeException('Conversation unavailable.');
        }
        foreach ($this->store->participants($conversation) as $participant) {
            if ($participant['id'] === $actor) {
                return;
            }
        }
        throw new RuntimeException('Conversation unavailable.');
    }

    private function identifier(string $id): void
    {
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,127}$/D', $id)) {
            throw new InvalidArgumentException('Invalid identifier.');
        }
    }
}
