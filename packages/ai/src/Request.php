<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

final class Request
{
    public readonly array $messages;

    public function __construct(
        public readonly string $model,
        array $messages,
        public readonly int $maxOutputTokens = 1024,
        public readonly ?float $temperature = null
    ) {
        if (trim($model) === '' || strlen($model) > 256 || preg_match('/[\x00-\x1f\x7f]/', $model)) {
            throw new \InvalidArgumentException('Invalid AI model.');
        }
        if (!array_is_list($messages) || !$messages || count($messages) > 200) {
            throw new \InvalidArgumentException('Supply 1 to 200 messages.');
        }
        $bytes = 0;
        $normalized = [];
        foreach ($messages as $message) {
            if (!is_array($message) || !in_array($message['role'] ?? null, ['system','user','assistant'], true)
                || !is_string($message['content'] ?? null) || trim($message['content']) === ''
                || !preg_match('//u', $message['content'])) {
                throw new \InvalidArgumentException('Invalid text message.');
            }
            $bytes += strlen($message['content']);
            if ($bytes > 512 * 1024) {
                throw new \InvalidArgumentException('AI context exceeds the byte limit.');
            }
            $normalized[] = ['role' => $message['role'], 'content' => $message['content']];
        }
        if ($maxOutputTokens < 1 || $maxOutputTokens > 65536) {
            throw new \InvalidArgumentException('Invalid output token limit.');
        }
        if ($temperature !== null && (!is_finite($temperature) || $temperature < 0 || $temperature > 2)) {
            throw new \InvalidArgumentException('Invalid temperature.');
        }
        $this->messages = $normalized;
    }
}
