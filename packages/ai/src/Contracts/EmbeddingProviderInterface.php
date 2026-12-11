<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Contracts;
use Tihloh\Prefab\AI\EmbeddingResponse;
interface EmbeddingProviderInterface
{
    /** @param list<string> $texts */
    public function embed(array $texts): EmbeddingResponse;
}
