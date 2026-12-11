<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Providers;
use Tihloh\Prefab\AI\Contracts\EmbeddingProviderInterface;
use Tihloh\Prefab\AI\Contracts\TransportInterface;
use Tihloh\Prefab\AI\EmbeddingResponse;
use Tihloh\Prefab\AI\ProviderException;
final class OpenAIEmbeddingProvider extends HttpProvider implements EmbeddingProviderInterface
{
    private readonly string $model;
    private readonly ?int $dimensions;
    public function __construct(string $endpoint,string $apiKey,TransportInterface $transport,string $model,bool $allowHttp=false,?int $dimensions=null)
    {
        self::validateModel($model,$dimensions);$this->model=$model;$this->dimensions=$dimensions;
        parent::__construct($endpoint,$apiKey,$transport,$allowHttp);
    }
    public function embed(array $texts): EmbeddingResponse
    {
        EmbeddingResponse::assertInputs($texts);
        $payload=['model'=>$this->model,'input'=>$texts,'encoding_format'=>'float'];
        if($this->dimensions!==null) $payload['dimensions']=$this->dimensions;
        $data=$this->post($payload);$rows=$data['data']??null;
        if(!is_array($rows)||!array_is_list($rows)||count($rows)!==count($texts)) throw new ProviderException('OpenAI returned an incomplete embedding batch.');
        $vectors=array_fill(0,count($texts),null);
        foreach($rows as $row){
            $index=$row['index']??null;$vector=$row['embedding']??null;
            if(!is_int($index)||$index<0||$index>=count($texts)||$vectors[$index]!==null||!is_array($vector)||!array_is_list($vector)) throw new ProviderException('OpenAI returned an invalid embedding item.');
            $vectors[$index]=$vector;
        }
        foreach($vectors as $vector) if($vector===null) throw new ProviderException('OpenAI omitted an embedding input.');
        return new EmbeddingResponse($vectors,'openai',$this->stringOr($data['model']??null,$this->model),$this->countTokens($data['usage']['prompt_tokens']??null));
    }
    private static function validateModel(string $model,?int $dimensions): void
    {
        if(trim($model)===''||strlen($model)>256||preg_match('/[\x00-\x1f\x7f]/',$model)) throw new \InvalidArgumentException('Invalid embedding model.');
        if($dimensions!==null&&($dimensions<1||$dimensions>8192)) throw new \InvalidArgumentException('Embedding dimensions must be between 1 and 8192.');
    }
}
