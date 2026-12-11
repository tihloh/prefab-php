<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge;
use InvalidArgumentException;
final class KnowledgeChunk
{
    public readonly array $embedding;
    public function __construct(
        public readonly string $id,
        public readonly string $collection,
        public readonly string $documentId,
        public readonly int $index,
        public readonly string $content,
        public readonly array $metadata,
        public readonly string $embeddingModel,
        array $embedding
    ) {
        if(!preg_match('/^[a-f0-9]{64}$/D',$id)||trim($collection)===''||strlen($collection)>120
            ||trim($documentId)===''||strlen($documentId)>191||preg_match('/[\x00-\x1f\x7f]/',$documentId)
            ||$index<0||trim($content)===''||strlen($content)>65536||!preg_match('//u',$content)
            ||trim($embeddingModel)===''||strlen($embeddingModel)>255) throw new InvalidArgumentException('Invalid knowledge chunk.');
        json_encode($metadata,JSON_THROW_ON_ERROR);
        $this->embedding=VectorMath::normalize($embedding);
    }
}
