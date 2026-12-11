<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge;
use InvalidArgumentException;
final class VectorMath
{
    public static function normalize(array $vector): array
    {
        if(!array_is_list($vector)||$vector===[]) throw new InvalidArgumentException('Embedding vector must be a non-empty list.');
        $values=[];
        foreach($vector as $value){
            if((!is_int($value)&&!is_float($value))||!is_finite((float)$value)) throw new InvalidArgumentException('Embedding vector must contain finite numbers.');
            $values[]=(float)$value;
        }
        return $values;
    }
    public static function cosine(array $left,array $right): float
    {
        $left=self::normalize($left);$right=self::normalize($right);
        if(count($left)!==count($right)) throw new InvalidArgumentException('Embedding dimensions do not match.');
        $dot=0.0;$leftNorm=0.0;$rightNorm=0.0;
        foreach($left as $i=>$value){$dot+=$value*$right[$i];$leftNorm+=$value*$value;$rightNorm+=$right[$i]*$right[$i];}
        if($leftNorm===0.0||$rightNorm===0.0) return 0.0;
        return max(-1.0,min(1.0,$dot/(sqrt($leftNorm)*sqrt($rightNorm))));
    }
}
