<?php
declare(strict_types=1);
require __DIR__.'/smoke.php';

use Tihloh\Prefab\AI\AIManager;
use Tihloh\Prefab\AI\Image;
use Tihloh\Prefab\AI\Contracts\TransportInterface;

final class ImageFixtureTransport implements TransportInterface {
    public array $requests=[];
    public function __construct(private array $replies) {}
    public function post(string $url,array $headers,array $payload): array {
        $this->requests[]=$payload;
        if (!$this->replies) throw new RuntimeException('Fixture exhausted.');
        return array_shift($this->replies);
    }
}
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lS8AAAAASUVORK5CYII=',true);
check(is_string($png),'fixture PNG decoded');
$image=Image::fromBytes($png);
check($image->mimeType==='image/png'&&$image->byteLength()===strlen($png),'image bytes validated');
rejects(fn()=>Image::fromBytes('not an image'),InvalidArgumentException::class);
rejects(fn()=>Image::fromBytes(str_repeat('x',Image::MAX_BYTES+1)),InvalidArgumentException::class);
$reply=['choices'=>[['message'=>['content'=>'The image is a small PNG.'],'finish_reason'=>'stop']],'usage'=>['prompt_tokens'=>12,'completion_tokens'=>8]];
$t=new ImageFixtureTransport([$reply]);
$ai=new AIManager(['provider'=>'openai','model'=>'vision-demo','api_key'=>'fixture'],transport:$t);
$result=$ai->askWithImages('Describe this screenshot.',[$image],'You analyze screenshots.');
check($result->text()==='The image is a small PNG.','image response normalized');
$msg=$t->requests[0]['messages'][1];
check($msg['content'][0]['type']==='text'&&$msg['content'][0]['text']==='Describe this screenshot.','OpenAI text part');
check($msg['content'][1]['type']==='image_url'&&str_starts_with($msg['content'][1]['image_url']['url'],'data:image/png;base64,'),'OpenAI data URI mapping');
check($t->requests[0]['messages'][0]['role']==='system','system prompt preserved');
$t=new ImageFixtureTransport([['done'=>true,'message'=>['content'=>'This is a screenshot.'],'prompt_eval_count'=>10,'eval_count'=>5]]);
$local=new AIManager(['provider'=>'ollama','model'=>'vision-demo'],transport:$t);
check($local->askWithImages('Describe it.',[$image])->text()==='This is a screenshot.','Ollama image response');
$localMessage=$t->requests[0]['messages'][0];
check($localMessage['content']==='Describe it.'&&count($localMessage['images'])===1&&base64_decode($localMessage['images'][0],true)===$png,'Ollama base64 image mapping');
rejects(fn()=>$ai->askWithImages('',[$image]),InvalidArgumentException::class);
rejects(fn()=>$ai->askWithImages('Describe',[]),InvalidArgumentException::class);
rejects(fn()=>$ai->askWithImages('Describe',[new stdClass]),InvalidArgumentException::class);
rejects(fn()=>$ai->askWithImages('Describe',[$image,$image,$image,$image,$image]),InvalidArgumentException::class);
rejects(fn()=>new \Tihloh\Prefab\AI\Request('vision',[['role'=>'system','content'=>[['type'=>'image','image'=>$image]]]]),InvalidArgumentException::class);
echo "PASS: validated image inputs, OpenAI-compatible data URI mapping, Ollama image mapping and limits\n";
