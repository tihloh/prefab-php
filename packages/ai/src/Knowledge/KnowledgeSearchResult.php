<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge;
use InvalidArgumentException;
final class KnowledgeSearchResult
{
    public function __construct(public readonly KnowledgeChunk $chunk,public readonly float $score)
    {
        if(!is_finite($score)||$score < -1.000001||$score > 1.000001) throw new InvalidArgumentException('Invalid similarity score.');
    }
}
