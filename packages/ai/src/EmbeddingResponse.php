<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;
use InvalidArgumentException;
final class EmbeddingResponse
{
    public readonly array $vectors;
    public function __construct(array $vectors, public readonly string $provider, public readonly string $model, public readonly ?int $inputTokens=null)
    {
        if (trim($provider)===''||trim($model)===''||!array_is_list($vectors)||$vectors===[]) throw new InvalidArgumentException('Invalid embedding response.');
        $dimensions=null;$normalized=[];
        foreach($vectors as $vector){
            if(!is_array($vector)||!array_is_list($vector)||$vector===[]) throw new InvalidArgumentException('Embedding vectors must be non-empty lists.');
            if($dimensions!==null&&count($vector)!==$dimensions) throw new InvalidArgumentException('Embedding vectors have inconsistent dimensions.');
            $dimensions=count($vector);$values=[];
            foreach($vector as $value){
                if((!is_int($value)&&!is_float($value))||!is_finite((float)$value)) throw new InvalidArgumentException('Embedding vectors must contain finite numbers.');
                $values[]=(float)$value;
            }
            $normalized[]=$values;
        }
        if($inputTokens!==null&&$inputTokens<0) throw new InvalidArgumentException('Invalid embedding token usage.');
        $this->vectors=$normalized;
    }
    public function dimensions(): int { return count($this->vectors[0]); }
    /** @param list<string> $texts */
    public static function assertInputs(array $texts): void
    {
        if(!array_is_list($texts)||$texts===[]||count($texts)>128) throw new InvalidArgumentException('Supply 1 to 128 embedding inputs.');
        $total=0;
        foreach($texts as $text){
            if(!is_string($text)||trim($text)===''||!preg_match('//u',$text)||strlen($text)>100000) throw new InvalidArgumentException('Embedding inputs must be non-empty UTF-8 text under 100 KB each.');
            $total+=strlen($text);
            if($total>512*1024) throw new InvalidArgumentException('Embedding input batch exceeds 512 KiB.');
        }
    }
}
