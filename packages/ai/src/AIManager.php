<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;
use Tihloh\Prefab\AI\Contracts\EmbeddingProviderInterface;
use Tihloh\Prefab\AI\Contracts\ProviderInterface;
use Tihloh\Prefab\AI\Contracts\TransportInterface;
use Tihloh\Prefab\AI\Providers\CompatibleEmbeddingProvider;
use Tihloh\Prefab\AI\Providers\CompatibleProvider;
use Tihloh\Prefab\AI\Providers\OllamaEmbeddingProvider;
use Tihloh\Prefab\AI\Providers\OllamaProvider;
use Tihloh\Prefab\AI\Providers\OpenAIEmbeddingProvider;
use Tihloh\Prefab\AI\Providers\OpenAIProvider;
use Tihloh\Prefab\AI\Transport\CurlTransport;
final class AIManager implements EmbeddingProviderInterface
{
    private readonly ProviderInterface $provider;
    private ?EmbeddingProviderInterface $embeddingProvider=null;
    private readonly string $model;
    private readonly int $maxOutputTokens;
    private readonly ?float $temperature;
    public function __construct(#[\SensitiveParameter] array $config,?ProviderInterface $provider=null,?TransportInterface $transport=null,?EmbeddingProviderInterface $embeddingProvider=null)
    {
        $this->model=$config['model']??'';$this->maxOutputTokens=$config['max_output_tokens']??1024;$this->temperature=$config['temperature']??null;
        new Request($this->model,[['role'=>'user','content'=>'validate']],$this->maxOutputTokens,$this->temperature);
        $name=$config['provider']??'openai';
        if(!is_string($name)||$name==='') throw new \InvalidArgumentException('Invalid AI provider.');
        $key=$config['api_key']??'';
        if(!is_string($key)) throw new \InvalidArgumentException('Invalid AI credential.');
        $allowHttp=($config['allow_http']??false)===true;
        $embeddingModel=$config['embedding_model']??null;
        if($embeddingModel!==null&&(!is_string($embeddingModel)||trim($embeddingModel)==='')) throw new \InvalidArgumentException('Invalid embedding model configuration.');
        $needsTransport=$provider===null||($embeddingProvider===null&&$embeddingModel!==null);
        if($transport===null&&$needsTransport) $transport=new CurlTransport($config['timeout']??60,$config['connect_timeout']??10);
        if($provider!==null) $this->provider=$provider;
        else {
            if(in_array($name,['openai','ollama-cloud'],true)&&$key==='') throw new \InvalidArgumentException('The selected AI provider requires an API key.');
            $this->provider=match($name){
                'openai'=>new OpenAIProvider($config['endpoint']??'https://api.openai.com/v1/chat/completions',$key,$transport,$allowHttp),
                'ollama'=>new OllamaProvider($config['endpoint']??'http://127.0.0.1:11434/api/chat',$key,$transport,$allowHttp),
                'ollama-cloud'=>new OllamaProvider($config['endpoint']??'https://ollama.com/api/chat',$key,$transport,$allowHttp),
                'compatible'=>new CompatibleProvider($config['endpoint']??'',$key,$transport,$allowHttp),
                default=>throw new \InvalidArgumentException('Unknown AI provider.'),
            };
        }
        if($embeddingProvider!==null) $this->embeddingProvider=$embeddingProvider;
        elseif($embeddingModel!==null){
            if(!$transport instanceof TransportInterface) throw new \InvalidArgumentException('An embedding transport is required.');
            $embeddingName=$config['embedding_provider']??$name;$embeddingKey=$config['embedding_api_key']??$key;
            if(!is_string($embeddingName)||!is_string($embeddingKey)) throw new \InvalidArgumentException('Invalid embedding provider configuration.');
            if(in_array($embeddingName,['openai','ollama-cloud'],true)&&$embeddingKey==='') throw new \InvalidArgumentException('The selected embedding provider requires an API key.');
            $dimensions=$config['embedding_dimensions']??null;
            if($dimensions!==null&&!is_int($dimensions)) throw new \InvalidArgumentException('Embedding dimensions must be an integer.');
            $endpoint=$config['embedding_endpoint']??match($embeddingName){
                'openai'=>'https://api.openai.com/v1/embeddings',
                'ollama'=>'http://127.0.0.1:11434/api/embed',
                'ollama-cloud'=>'https://ollama.com/api/embed',
                'compatible'=>'',
                default=>throw new \InvalidArgumentException('Unknown embedding provider.'),
            };
            $this->embeddingProvider=match($embeddingName){
                'openai'=>new OpenAIEmbeddingProvider($endpoint,$embeddingKey,$transport,$embeddingModel,$allowHttp,$dimensions),
                'ollama','ollama-cloud'=>new OllamaEmbeddingProvider($endpoint,$embeddingKey,$transport,$embeddingModel,$allowHttp,$dimensions),
                'compatible'=>new CompatibleEmbeddingProvider($endpoint,$embeddingKey,$transport,$embeddingModel,$allowHttp,$dimensions),
                default=>throw new \InvalidArgumentException('Unknown embedding provider.'),
            };
        }
    }
    public function ask(string $prompt,?string $instructions=null): Response
    {
        $messages=[];if($instructions!==null&&trim($instructions)!=='') $messages[]=['role'=>'system','content'=>$instructions];
        $messages[]=['role'=>'user','content'=>$prompt];return $this->chat($messages);
    }
    /** @param list<Image> $images */
    public function askWithImages(string $prompt,array $images,?string $instructions=null): Response
    {
        if(trim($prompt)===''||!array_is_list($images)||!$images||count($images)>4) throw new \InvalidArgumentException('Provide a prompt and 1 to 4 images.');
        foreach($images as $image) if(!$image instanceof Image) throw new \InvalidArgumentException('Image inputs must be validated Image objects.');
        $messages=[];if($instructions!==null&&trim($instructions)!=='') $messages[]=['role'=>'system','content'=>$instructions];
        $parts=[['type'=>'text','text'=>$prompt]];foreach($images as $image) $parts[]=['type'=>'image','image'=>$image];
        $messages[]=['role'=>'user','content'=>$parts];return $this->chat($messages);
    }
    public function chat(array $messages,?int $maxOutputTokens=null,array $tools=[]): Response
    {
        return $this->provider->generate(new Request($this->model,$messages,$maxOutputTokens??$this->maxOutputTokens,$this->temperature,$tools));
    }
    public function embed(array $texts): EmbeddingResponse
    {
        if($this->embeddingProvider===null) throw new \LogicException('Configure embedding_model or inject an embedding provider before requesting embeddings.');
        return $this->embeddingProvider->embed($texts);
    }
    public function agent(string $name): Agent { return new Agent($this,$name); }
    public function conversation(?string $instructions=null): Conversation { return new Conversation($this,$instructions); }
}
