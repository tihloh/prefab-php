<?php
declare(strict_types=1);

// Run with or without Composer; no network or credentials are required.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Tihloh\\Prefab\\AI\\';
    if (str_starts_with($class, $prefix)) {
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require $file;
    }
});
use Tihloh\Prefab\AI\AIManager;
use Tihloh\Prefab\AI\ProviderException;
use Tihloh\Prefab\AI\Contracts\TransportInterface;

function check(bool $ok, string $name): void {
    if (!$ok) throw new RuntimeException('FAIL: ' . $name);
}
function rejects(callable $fn, string $type): void {
    try { $fn(); } catch (Throwable $e) { check($e instanceof $type, 'expected ' . $type); return; }
    throw new RuntimeException('Expected failure: ' . $type);
}
final class FixtureTransport implements TransportInterface {
    public array $requests = [];
    public array $reply = [];
    public bool $fail = false;
    public function post(string $url, array $headers, array $payload): array {
        $this->requests[] = [$url,$headers,$payload];
        if ($this->fail) throw new ProviderException('Fixture failure.');
        return $this->reply;
    }
}
$t = new FixtureTransport();
$t->reply = ['model'=>'demo','choices'=>[['message'=>['content'=>'Hello'],'finish_reason'=>'stop']],
    'usage'=>['prompt_tokens'=>4,'completion_tokens'=>2]];
$ai = new AIManager(['provider'=>'openai','api_key'=>'fixture-only','model'=>'demo'], transport:$t);
$r = $ai->ask('Hi','Be concise.');
check($r->text()==='Hello' && $r->totalTokens()===6, 'normalized response');
check($t->requests[0][0]==='https://api.openai.com/v1/chat/completions', 'OpenAI endpoint');
check($t->requests[0][1]['Authorization']==='Bearer fixture-only', 'auth');
check($t->requests[0][2]['max_completion_tokens']===1024 && $t->requests[0][2]['store']===false, 'OpenAI options');
$c = $ai->conversation('Instructions');
$c->ask('First'); $c->ask('Second');
check(count($t->requests[2][2]['messages'])===4 && count($c->messages())===5, 'multi-turn context');
$t->fail=true; rejects(fn()=>$c->ask('Failure'), ProviderException::class);
check(count($c->messages())===5, 'failed turn does not persist');
$t->fail=false; $c->reset(); check(count($c->messages())===1, 'reset preserves instructions');
$t->reply=['model'=>'local','message'=>['content'=>'Local answer'],'done'=>true,'prompt_eval_count'=>7,'eval_count'=>3];
$local=new AIManager(['provider'=>'ollama','model'=>'local','max_output_tokens'=>128],transport:$t);
check($local->ask('Hi')->totalTokens()===10, 'Ollama normalized usage');
$last=end($t->requests);
check($last[0]==='http://127.0.0.1:11434/api/chat' && $last[1]===[] && $last[2]['options']['num_predict']===128, 'Ollama request');
$cloud=new AIManager(['provider'=>'ollama-cloud','model'=>'cloud','api_key'=>'fixture-only'],transport:$t);
$cloud->ask('Hi');$last=end($t->requests);
check($last[0]==='https://ollama.com/api/chat' && $last[1]['Authorization']==='Bearer fixture-only', 'Ollama cloud');
$t->reply=['choices'=>[['message'=>['content'=>'Compatible']]]];
$compatible=new AIManager(['provider'=>'compatible','model'=>'custom','endpoint'=>'https://example.invalid/v1/chat/completions'],transport:$t);
check($compatible->ask('Hi')->totalTokens()===null, 'missing usage stays unknown');
$last=end($t->requests);check(isset($last[2]['max_tokens'])&&!isset($last[2]['store']), 'compatible options');
rejects(fn()=>new AIManager(['model'=>'demo','provider'=>'openai']),InvalidArgumentException::class);
rejects(fn()=>new AIManager(['model'=>'demo','provider'=>'compatible','endpoint'=>'http://example.invalid/api']),InvalidArgumentException::class);
rejects(fn()=>new AIManager(['model'=>'demo','provider'=>'ollama','api_key'=>'secret']),InvalidArgumentException::class);
rejects(fn()=>$ai->ask(''),InvalidArgumentException::class);
rejects(fn()=>$ai->chat([['role'=>'tool','content'=>'not supported']]),InvalidArgumentException::class);
$t->reply=['choices'=>[['message'=>['content'=>null]]]];
rejects(fn()=>$ai->ask('Hi'),ProviderException::class);
echo "PASS: provider adapters, conversation, configuration and failure handling\n";
