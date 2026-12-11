<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Contracts;

interface TransportInterface
{
    /** @param array<string,string> $headers */
    public function post(string $url, array $headers, array $payload): array;
}
