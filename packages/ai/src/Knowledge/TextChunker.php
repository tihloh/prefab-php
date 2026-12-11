<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge;
use InvalidArgumentException;
final class TextChunker
{
    public function __construct(private readonly int $maxWords=400,private readonly int $overlapWords=60)
    {
        if($maxWords<1||$maxWords>2000||$overlapWords<0||$overlapWords>=$maxWords) throw new InvalidArgumentException('Invalid text chunk size or overlap.');
    }
    /** @return list<string> */
    public function chunk(string $text): array
    {
        if(!preg_match('//u',$text)) throw new InvalidArgumentException('Source text must be valid UTF-8.');
        $normalized=preg_replace('/\s+/u',' ',trim($text));
        if(!is_string($normalized)||$normalized==='') return [];
        $words=preg_split('/\s+/u',$normalized,-1,PREG_SPLIT_NO_EMPTY);
        if(!is_array($words)||$words===[]) return [];
        $tokens=[];
        foreach($words as $word){
            if(strlen($word)>8192){
                $characters=preg_split('//u',$word,-1,PREG_SPLIT_NO_EMPTY);
                if(!is_array($characters)) throw new InvalidArgumentException('Unable to split source text.');
                array_push($tokens,...$characters);
            }else $tokens[]=$word;
        }
        $words=$tokens;
        $chunks=[];$count=count($words);$start=0;
        while($start<$count){
            $end=min($count,$start+$this->maxWords);
            if($end<$count){
                $minimum=$start+(int)floor(($end-$start)*0.65);
                for($i=$end-1;$i>=$minimum;$i--){
                    if(preg_match('/[.!?。！？]$/u',$words[$i])){$end=$i+1;break;}
                }
            }
            $part=trim(implode(' ',array_slice($words,$start,$end-$start)));
            if($part!=='') $chunks[]=$part;
            if($end>=$count) break;
            $start=max($start+1,$end-$this->overlapWords);
        }
        return $chunks;
    }
}
