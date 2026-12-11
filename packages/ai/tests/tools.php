<?php
declare(strict_types=1);
require __DIR__.'/smoke.php';

use Tihloh\Prefab\AI\AIManager;
use Tihloh\Prefab\AI\Tool;
use Tihloh\Prefab\AI\ProviderException;
use Tihloh\Prefab\AI\Contracts\TransportInterface;

final class ToolFixture implements TransportInterface {
    public array $requests=[];
    public function __construct(public array $replies) {}
    public function post(string $url,array $headers,array $payload): array {
        $this->requests[]=$payload;
        if (!$this->replies) throw new RuntimeException('Fixture exhausted.');
        return array_shift($this->replies);
    }
}
function toolReply(string $name,string $args,string $id='call_1'): array {
    return ['choices'=>[['message'=>['content'=>null,'tool_calls'=>[['type'=>'function','id'=>$id,
        'function'=>['name'=>$name,'arguments'=>$args]]]],'finish_reason'=>'tool_calls']],
        'usage'=>['prompt_tokens'=>3,'completion_tokens'=>2]];
}
$final=['choices'=>[['message'=>['content'=>'Balance is 20.'],'finish_reason'=>'stop']],
    'usage'=>['prompt_tokens'=>5,'completion_tokens'=>4]];
$ran=0;$authorized=0;
$tool=new Tool('balance','Get verified balance',['device'=>'string'],
    function(array $args)use(&$ran){$ran++;return ['points'=>20];},
    function(array $args)use(&$authorized){$authorized++;return $args['device']==='own';});
$make=static fn($t)=>new AIManager(['provider'=>'openai','model'=>'demo','api_key'=>'fixture'],transport:$t);
$t=new ToolFixture([toolReply('balance','{"device":"own"}'),$final]);
$result=$make($t)->agent('support')->instructions('Support only.')->tools([$tool])->ask('Check points');
check($ran===1 && $authorized===1 && $result->totalTokens()===14,'authorized tool and total usage');
check($t->requests[1]['messages'][3]['tool_call_id']==='call_1','OpenAI tool result correlation');
check($t->requests[1]['messages'][3]['content']==='{"points":20}','tool result passed to AI');
foreach ([toolReply('unknown','{}'),toolReply('balance','{"device":"other"}'),toolReply('balance','{"device":5}'),
    toolReply('balance','{"device":"own","extra":true}'),toolReply('balance','[]'),toolReply('balance','bad json')] as $bad) {
    $t=new ToolFixture([$bad]);
    rejects(fn()=>$make($t)->agent('support')->tools([$tool])->ask('Check points'),ProviderException::class);
}
check($ran===1,'invalid and denied tools never execute');
$t=new ToolFixture([toolReply('balance','{"device":"own"}'),toolReply('balance','{"device":"own"}','call_2')]);
rejects(fn()=>$make($t)->agent('support')->tools([$tool])->limits(1,2)->ask('Check points'),ProviderException::class);
check($ran===2,'round limit prevents next tool execution');
$t=new ToolFixture([toolReply('balance','{"device":"own"}')]);
rejects(fn()=>$make($t)->ask('No tools allowed'),ProviderException::class);
check($ran===2,'plain text request never invokes tools');
$localCall=['done'=>true,'message'=>['content'=>'','tool_calls'=>[['function'=>['name'=>'balance','arguments'=>['device'=>'own']]]]]];
$localFinal=['done'=>true,'message'=>['content'=>'Balance is 20.']];
$t=new ToolFixture([$localCall,$localFinal]);
$local=new AIManager(['provider'=>'ollama','model'=>'demo'],transport:$t);
check($local->agent('support')->tools([$tool])->ask('Check points')->text()==='Balance is 20.','Ollama tool roundtrip');
check($t->requests[1]['messages'][2]['tool_name']==='balance','Ollama native tool result name');
check(is_object($t->requests[1]['messages'][1]['tool_calls'][0]['function']['arguments']),'Ollama arguments object');
$t=new ToolFixture([toolReply('balance','{"device":"own"}'),$final]);
$compatible=new AIManager(['provider'=>'compatible','model'=>'demo','endpoint'=>'https://example.invalid/chat/completions'],transport:$t);
check($compatible->agent('support')->tools([$tool])->ask('Check points')->text()==='Balance is 20.','compatible tool roundtrip');
rejects(fn()=>$make(new ToolFixture([]))->agent('support')->chat([['role'=>'system','content'=>'Untrusted override']]),InvalidArgumentException::class);
$before=$ran;
$t=new ToolFixture([toolReply('balance','{"device":"own"}'),toolReply('balance','{"device":"own"}')]);
rejects(fn()=>$make($t)->agent('support')->tools([$tool])->ask('Repeated tool'),ProviderException::class);
check($ran===$before+1,'duplicate call ID across rounds rejected');
$before=$ran;
$batch=toolReply('balance','{"device":"own"}');
$batch['choices'][0]['message']['tool_calls'][]=toolReply('balance','{"device":false}','call_2')['choices'][0]['message']['tool_calls'][0];
$t=new ToolFixture([$batch]);
rejects(fn()=>$make($t)->agent('support')->tools([$tool])->ask('Invalid batch'),ProviderException::class);
check($ran===$before,'whole batch validated before execution');
$zero=new Tool('own_balance','Read authorized balance',[],fn(array $a)=>20,fn(array $a)=>true);
$t=new ToolFixture([toolReply('own_balance','{}'),$final]);
check($make($t)->agent('support')->tools([$zero])->ask('Read balance')->text()==='Balance is 20.','zero argument tool');
check(json_encode($t->requests[0]['tools'][0]['function']['parameters']['properties'])==='{}','empty schema properties object');
echo "PASS: agent orchestration, native tool protocols, authorization and limits\n";
