<?php
declare(strict_types=1);
require __DIR__.'/smoke.php';
use Tihloh\Prefab\AI\AIManager;
use Tihloh\Prefab\AI\EmbeddingResponse;
use Tihloh\Prefab\AI\Contracts\EmbeddingProviderInterface;
use Tihloh\Prefab\AI\Contracts\TransportInterface;
use Tihloh\Prefab\AI\ProviderException;
final class EmbeddingFixtureTransport implements TransportInterface
{
    public array $requests=[];
    public function __construct(private array $replies) {}
    public function post(string $url,array $headers,array $payload): array
    {
        $this->requests[]=[$url,$headers,$payload];
        if(!$this->replies) throw new RuntimeException('Fixture exhausted.');
        return array_shift($this->replies);
    }
}
final class InjectedEmbeddingFixture implements EmbeddingProviderInterface
{
    public function embed(array $texts): EmbeddingResponse
    {
        EmbeddingResponse::assertInputs($texts);
        return new EmbeddingResponse(array_fill(0,count($texts),[1.0,0.0]),'fixture','fixture-embed');
    }
}
$reply=['model'=>'text-embedding-3-small','data'=>[
    ['index'=>1,'embedding'=>[0.0,1.0]],['index'=>0,'embedding'=>[1.0,0.0]]
],'usage'=>['prompt_tokens'=>9,'total_tokens'=>9]];
$t=new EmbeddingFixtureTransport([$reply]);
$ai=new AIManager(['provider'=>'openai','api_key'=>'fixture','model'=>'chat-model','embedding_model'=>'text-embedding-3-small','embedding_dimensions'=>2],transport:$t);
$e=$ai->embed(['first text','second text']);
check($e->provider==='openai'&&$e->model==='text-embedding-3-small'&&$e->inputTokens===9,'OpenAI embedding metadata');
check($e->vectors===[[1.0,0.0],[0.0,1.0]]&&$e->dimensions()===2,'OpenAI vectors sorted by index');
check($t->requests[0][0]==='https://api.openai.com/v1/embeddings','OpenAI embeddings endpoint');
check($t->requests[0][1]['Authorization']==='Bearer fixture','OpenAI embeddings authorization');
check($t->requests[0][2]['input']===['first text','second text']&&$t->requests[0][2]['dimensions']===2,'OpenAI embedding payload');
$t=new EmbeddingFixtureTransport([['model'=>'nomic-embed-text','embeddings'=>[[0.5,0.5],[0.25,0.75]],'prompt_eval_count'=>11]]);
$local=new AIManager(['provider'=>'ollama','model'=>'chat-model','embedding_model'=>'nomic-embed-text'],transport:$t);
$localResult=$local->embed(['first','second']);
check($localResult->provider==='ollama'&&$localResult->inputTokens===11,'Ollama embedding metadata');
check($t->requests[0][0]==='http://127.0.0.1:11434/api/embed','Ollama current embed endpoint');
check($t->requests[0][2]['truncate']===false&&count($t->requests[0][2]['input'])===2,'Ollama batch and no silent truncation');
$t=new EmbeddingFixtureTransport([['model'=>'custom-embed','data'=>[['index'=>0,'embedding'=>[0.2,0.8]]],'usage'=>['prompt_tokens'=>3]]]);
$compatible=new AIManager(['provider'=>'compatible','model'=>'chat-model','endpoint'=>'https://example.invalid/v1/chat/completions',
    'embedding_provider'=>'compatible','embedding_endpoint'=>'https://example.invalid/v1/embeddings','embedding_model'=>'custom-embed'],transport:$t);
check($compatible->embed(['query'])->vectors===[[0.2,0.8]],'compatible embedding adapter');
check($t->requests[0][0]==='https://example.invalid/v1/embeddings','compatible endpoint is explicit');
$injected=new AIManager(['provider'=>'openai','model'=>'chat-model','api_key'=>'fixture'],transport:new EmbeddingFixtureTransport([]),embeddingProvider:new InjectedEmbeddingFixture());
check($injected->embed(['custom'])->provider==='fixture','injected embedding provider');
rejects(fn()=>$ai->embed([]),InvalidArgumentException::class);
rejects(fn()=>$ai->embed(['']),InvalidArgumentException::class);
rejects(fn()=>$ai->embed([str_repeat('x',100001)]),InvalidArgumentException::class);
rejects(fn()=>new EmbeddingResponse([[1.0],[1.0,2.0]],'test','model'),InvalidArgumentException::class);
rejects(fn()=>new EmbeddingResponse([[INF]],'test','model'),InvalidArgumentException::class);
$bad=new EmbeddingFixtureTransport([['model'=>'text-embedding-3-small','data'=>[['index'=>0,'embedding'=>[1.0,0.0]]]]]);
$badAi=new AIManager(['provider'=>'openai','api_key'=>'fixture','model'=>'chat','embedding_model'=>'text-embedding-3-small'],transport:$bad);
rejects(fn()=>$badAi->embed(['a','b']),ProviderException::class);
$missing=new AIManager(['provider'=>'openai','api_key'=>'fixture','model'=>'chat'],transport:new EmbeddingFixtureTransport([]));
rejects(fn()=>$missing->embed(['a']),LogicException::class);
echo "PASS: OpenAI, Ollama and compatible embeddings, validation and provider injection\n";
