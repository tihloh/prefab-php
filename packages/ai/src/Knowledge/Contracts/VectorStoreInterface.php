<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge\Contracts;
use Tihloh\Prefab\AI\Knowledge\KnowledgeSearchResult;
interface VectorStoreInterface
{
    public function replaceDocument(string $collection,string $documentId,array $chunks): void;
    public function deleteDocument(string $collection,string $documentId): int;
    /** @return list<KnowledgeSearchResult> */
    public function search(string $collection,string $embeddingModel,array $queryVector,int $limit=5,array $filters=[]): array;
}
