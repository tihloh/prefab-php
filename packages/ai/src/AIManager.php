<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

use Tihloh\Prefab\AI\Contracts\ProviderInterface;
use Tihloh\Prefab\AI\Contracts\TransportInterface;
use Tihloh\Prefab\AI\Providers\OpenAIProvider;
use Tihloh\Prefab\AI\Providers\CompatibleProvider;
use Tihloh\Prefab\AI\Providers\OllamaProvider;
use Tihloh\Prefab\AI\Transport\CurlTransport;

final class AIManager
{
    private readonly ProviderInterface $provider;
    private readonly string $model;
    private readonly int $maxOutputTokens;
    private readonly ?float $temperature;

    public function __construct(#[\SensitiveParameter] array $config, ?ProviderInterface $provider=null, ?TransportInterface $transport=null)
    {
        $this->model=$config['model']??'';$this->maxOutputTokens=$config['max_output_tokens']??1024;$this->temperature=$config['temperature']??null;
        new Request($this->model,[['role'=>'user','content'=>'validate']],$this->maxOutputTokens,$this->temperature);
        if ($provider!==null) {$this->provider=$provider;return;}
        $transport??=new CurlTransport($config['timeout']??60,$config['connect_timeout']??10);
        $name=$config['provider']??'openai';$key=$config['api_key']??'';$allowHttp=($config['allow_http']??false)===true;
        if (in_array($name,['openai','ollama-cloud'],true)&&$key==='') throw new \InvalidArgumentException('The selected AI provider requires an API key.');
        $this->provider=match($name) {
            'openai'=>new OpenAIProvider($config['endpoint']??'https://api.openai.com/v1/chat/completions',$key,$transport,$allowHttp),
            'ollama'=>new OllamaProvider($config['endpoint']??'http://127.0.0.1:11434/api/chat',$key,$transport,$allowHttp),
            'ollama-cloud'=>new OllamaProvider($config['endpoint']??'https://ollama.com/api/chat',$key,$transport,$allowHttp),
            'compatible'=>new CompatibleProvider($config['endpoint']??'',$key,$transport,$allowHttp),
            default=>throw new \InvalidArgumentException('Unknown AI provider.'),
        };
    }

    public function ask(string $prompt, ?string $instructions=null): Response
    {
        $messages=[];if ($instructions!==null&&trim($instructions)!=='') $messages[]=['role'=>'system','content'=>$instructions];
        $messages[]=['role'=>'user','content'=>$prompt];return $this->chat($messages);
    }

    /** @param list<Image> $images Send validated images with a text prompt. */
    public function askWithImages(string $prompt, array $images, ?string $instructions=null): Response
    {
        if (trim($prompt)===''||!array_is_list($images)||!$images||count($images)>4) throw new \InvalidArgumentException('Provide a prompt and 1 to 4 images.');
        foreach ($images as $image) if (!$image instanceof Image) throw new \InvalidArgumentException('Image inputs must be validated Image objects.');
        $messages=[];if ($instructions!==null&&trim($instructions)!=='') $messages[]=['role'=>'system','content'=>$instructions];
        $parts=[['type'=>'text','text'=>$prompt]];
        foreach ($images as $image) $parts[]=['type'=>'image','image'=>$image];
        $messages[]=['role'=>'user','content'=>$parts];return $this->chat($messages);
    }

    public function chat(array $messages, ?int $maxOutputTokens=null, array $tools=[]): Response
    {
        return $this->provider->generate(new Request($this->model,$messages,$maxOutputTokens??$this->maxOutputTokens,$this->temperature,$tools));
    }
    public function agent(string $name): Agent {return new Agent($this,$name);}
    public function conversation(?string $instructions=null): Conversation {return new Conversation($this,$instructions);}
}
