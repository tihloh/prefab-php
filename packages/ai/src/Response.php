<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

final class Response
{
    public function __construct(
        public readonly string $content,
        public readonly string $provider,
        public readonly string $model,
        public readonly ?int $inputTokens = null,
        public readonly ?int $outputTokens = null,
        public readonly ?string $finishReason = null,
        public readonly array $toolCalls = []
    ) {}

    public function text(): string
    {
        return $this->content;
    }

    /** A missing usage count is unknown, not zero. */
    public function totalTokens(): ?int
    {
        return $this->inputTokens === null || $this->outputTokens === null
            ? null : $this->inputTokens + $this->outputTokens;
    }
}
