<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Providers;
use Tihloh\Prefab\AI\Contracts\EmbeddingProviderInterface;
use Tihloh\Prefab\AI\Contracts\TransportInterface;
use Tihloh\Prefab\AI\EmbeddingResponse;
use Tihloh\Prefab\AI\ProviderException;
final class OllamaEmbeddingProvider extends HttpProvider implements EmbeddingProviderInterface
{
    private readonly string $model;
    private readonly ?int $dimensions;
    public function __construct(string $endpoint,string $apiKey,TransportInterface $transport,string $model,bool $allowHttp=false,?int $dimensions=null)
    {
        if(trim($model)===''||strlen($model)>256||preg_match('/[\x00-\x1f\x7f]/',$model)) throw new \InvalidArgumentException('Invalid embedding model.');
        if($dimensions!==null&&($dimensions<1||$dimensions>8192)) throw new \InvalidArgumentException('Embedding dimensions must be between 1 and 8192.');
        $this->model=$model;$this->dimensions=$dimensions;parent::__construct($endpoint,$apiKey,$transport,$allowHttp);
    }
    public function embed(array $texts): EmbeddingResponse
    {
        EmbeddingResponse::assertInputs($texts);
        $payload=['model'=>$this->model,'input'=>$texts,'truncate'=>false];
        if($this->dimensions!==null) $payload['dimensions']=$this->dimensions;
        $data=$this->post($payload);$vectors=$data['embeddings']??null;
        if(!is_array($vectors)||!array_is_list($vectors)||count($vectors)!==count($texts)) throw new ProviderException('Ollama returned an incomplete embedding batch.');
        return new EmbeddingResponse($vectors,'ollama',$this->stringOr($data['model']??null,$this->model),$this->countTokens($data['prompt_eval_count']??null));
    }
}
