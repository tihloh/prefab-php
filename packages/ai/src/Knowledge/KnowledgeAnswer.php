<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge;
use Tihloh\Prefab\AI\Response;
final class KnowledgeAnswer
{
    /** @param list<KnowledgeSearchResult> $sources */
    public function __construct(public readonly Response $response,public readonly array $sources) {}
    public function text(): string { return $this->response->text(); }
}
