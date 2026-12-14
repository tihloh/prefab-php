<?php
declare(strict_types=1);
namespace Tihloh\Prefab\Chat\Stores;

use RuntimeException;
use Tihloh\Prefab\Chat\Contracts\ChatStoreInterface;

/** Request-local fixture adapter. Not persistent or suitable for production. */
final class InMemoryChatStore implements ChatStoreInterface
{
    private array $threads = [];

    public function create(string $conversation, array $participants): void
    {
        if (isset($this->threads[$conversation])) {
            throw new RuntimeException('Conversation already exists.');
        }
        $this->threads[$conversation] = ['participants' => $participants, 'messages' => [], 'reads' => [], 'requests' => []];
    }

    public function participants(string $conversation): array
    {
        return $this->threads[$conversation]['participants'] ?? [];
    }

    public function append(string $conversation, string $sender, string $body, array $attachments, string $requestId): array
    {
        $thread = &$this->threads[$conversation];
        $key = $sender . '|' . $requestId;
        if (isset($thread['requests'][$key])) {
            $existing = $thread['messages'][$thread['requests'][$key] - 1];
            if ($existing['body'] !== $body || $existing['attachments'] !== $attachments) {
                throw new RuntimeException('Conflicting request ID.');
            }
            return $existing;
        }
        $message = [
            'id' => count($thread['messages']) + 1,
            'conversation' => $conversation,
            'sender' => $sender,
            'body' => $body,
            'attachments' => $attachments,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
        $thread['messages'][] = $message;
        $thread['requests'][$key] = $message['id'];
        return $message;
    }

    public function history(string $conversation, int $after, int $limit): array
    {
        return array_slice($this->threads[$conversation]['messages'], $after, $limit);
    }

    public function markRead(string $conversation, string $participant, int $through): void
    {
        $thread = &$this->threads[$conversation];
        if ($through > count($thread['messages'])) {
            throw new RuntimeException('Read cursor exceeds history.');
        }
        $thread['reads'][$participant] = max($thread['reads'][$participant] ?? 0, $through);
    }

    public function unread(string $conversation, string $participant): int
    {
        $thread = $this->threads[$conversation];
        $cursor = $thread['reads'][$participant] ?? 0;
        $count = 0;
        foreach ($thread['messages'] as $message) {
            if ($message['id'] > $cursor && $message['sender'] !== $participant) {
                $count++;
            }
        }
        return $count;
    }
}
