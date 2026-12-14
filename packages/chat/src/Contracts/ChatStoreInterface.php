<?php
declare(strict_types=1);
namespace Tihloh\Prefab\Chat\Contracts;

/**
 * Trusted storage adapter. All operations must be atomic where appropriate.
 * A conversation is isolated by its opaque ID. IDs and actor identities are
 * resolved by the host application, never trusted directly from HTTP input.
 */
interface ChatStoreInterface
{
    public function create(string $conversation, array $participants): void;
    public function participants(string $conversation): array;
    public function append(string $conversation, string $sender, string $body, array $attachments, string $requestId): array;
    public function history(string $conversation, int $after, int $limit): array;
    public function markRead(string $conversation, string $participant, int $through): void;
    public function unread(string $conversation, string $participant): int;
}
