<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge\Stores;
use InvalidArgumentException;
use Tihloh\Prefab\AI\Knowledge\Contracts\VectorStoreInterface;
use Tihloh\Prefab\AI\Knowledge\KnowledgeChunk;
use Tihloh\Prefab\AI\Knowledge\KnowledgeSearchResult;
use Tihloh\Prefab\AI\Knowledge\VectorMath;
final class InMemoryVectorStore implements VectorStoreInterface
{
    /** @var array<string,array<string,KnowledgeChunk>> */
    private array $chunks=[];
    public function replaceDocument(string $collection,string $documentId,array $chunks): void
    {
        if(!array_is_list($chunks)) throw new InvalidArgumentException('Knowledge chunks must be a list.');
        $next=$this->chunks[$collection]??[];
        foreach($next as $id=>$existing) if($existing->documentId===$documentId) unset($next[$id]);
        foreach($chunks as $chunk){
            if(!$chunk instanceof KnowledgeChunk||$chunk->collection!==$collection||$chunk->documentId!==$documentId) throw new InvalidArgumentException('Chunk does not belong to the replaced document.');
            $next[$chunk->id]=$chunk;
        }
        $this->chunks[$collection]=$next;
    }
    public function deleteDocument(string $collection,string $documentId): int
    {
        $removed=0;
        foreach($this->chunks[$collection]??[] as $id=>$chunk){
            if($chunk->documentId===$documentId){unset($this->chunks[$collection][$id]);$removed++;}
        }
        return $removed;
    }
    public function search(string $collection,string $embeddingModel,array $queryVector,int $limit=5,array $filters=[]): array
    {
        if($limit<1||$limit>100) throw new InvalidArgumentException('Search limit must be between 1 and 100.');
        $queryVector=VectorMath::normalize($queryVector);$results=[];
        foreach($this->chunks[$collection]??[] as $chunk){
            if($chunk->embeddingModel!==$embeddingModel||!self::matches($chunk->metadata,$filters)) continue;
            $results[]=new KnowledgeSearchResult($chunk,VectorMath::cosine($queryVector,$chunk->embedding));
        }
        usort($results,static fn(KnowledgeSearchResult $a,KnowledgeSearchResult $b): int => ($b->score<=>$a->score)?:strcmp($a->chunk->id,$b->chunk->id));
        return array_slice($results,0,$limit);
    }
    private static function matches(array $metadata,array $filters): bool
    {
        foreach($filters as $key=>$value) if(!array_key_exists($key,$metadata)||$metadata[$key]!==$value) return false;
        return true;
    }
}
