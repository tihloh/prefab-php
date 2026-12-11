<?php
declare(strict_types=1);
require __DIR__.'/smoke.php';

use Tihloh\Prefab\AI\AIManager;
use Tihloh\Prefab\AI\EmbeddingResponse;
use Tihloh\Prefab\AI\Contracts\EmbeddingProviderInterface;
use Tihloh\Prefab\AI\Knowledge\KnowledgeManager;
use Tihloh\Prefab\AI\Knowledge\TextChunker;
use Tihloh\Prefab\AI\Knowledge\Stores\InMemoryVectorStore;
use Tihloh\Prefab\AI\Knowledge\Stores\PdoVectorStore;

final class KnowledgeEmbeddingFixture implements EmbeddingProviderInterface
{
    public array $batches=[];
    public function embed(array $texts): EmbeddingResponse
    {
        EmbeddingResponse::assertInputs($texts);$this->batches[]=$texts;$vectors=[];
        foreach($texts as $text){
            $text=strtolower($text);
            $vectors[]=[
                str_contains($text,'refund')||str_contains($text,'return')?1.0:0.0,
                str_contains($text,'device')||str_contains($text,'pair')?1.0:0.0,
                str_contains($text,'voucher')||str_contains($text,'load')?1.0:0.0,
            ];
        }
        return new EmbeddingResponse($vectors,'fixture','fixture-embedding-v1');
    }
}
$chunker=new TextChunker(8,2);
$parts=$chunker->chunk('One two three four five six seven eight. Nine ten eleven twelve thirteen fourteen fifteen sixteen.');
check(count($parts)>=2,'chunker splits long text');
check(count(explode(' ',$parts[0]))<=8,'chunker respects maximum word count');
check(str_starts_with($parts[1],'seven eight.'),'chunker retains configured overlap');
rejects(fn()=>new TextChunker(5,5),InvalidArgumentException::class);
$cjkChunks=(new TextChunker(100,10))->chunk(str_repeat('界',5000));
check(count($cjkChunks)>1&&max(array_map('strlen',$cjkChunks))<8192,'long unspaced Unicode text is safely split');
rejects(fn()=>$chunker->chunk("\xFF"),InvalidArgumentException::class);

$embeddings=new KnowledgeEmbeddingFixture();
$store=new InMemoryVectorStore();
$knowledge=new KnowledgeManager($embeddings,$store,new TextChunker(30,5),'support',2);
$count=$knowledge->ingest('refund-policy','Refund requests must be submitted within 14 days. Customers should keep the receipt.',
    ['title'=>'Refund policy','department'=>'support','tenant'=>'tenant-a']);
check($count===1,'document indexed');
$knowledge->ingest('device-guide','Pair the device with the customer account before using the voucher.',
    ['title'=>'Device guide','department'=>'support','tenant'=>'tenant-a']);
$knowledge->ingest('private-policy','Refund requests for this tenant are handled by the finance team.',
    ['title'=>'Private policy','department'=>'finance','tenant'=>'tenant-b']);
$results=$knowledge->search('refund request',5,['tenant'=>'tenant-a']);
check(count($results)===1&&$results[0]->chunk->documentId==='refund-policy','semantic ranking, minimum similarity and exact metadata filter');
check($results[0]->score>0.0,'positive similarity is retained');
check(count($knowledge->search('refund request',5,['tenant'=>'tenant-b']))===1,'tenant metadata filter');
check(count($knowledge->search('device pair',5))===1,'unrelated zero-similarity documents are excluded');
$knowledge->ingest('refund-policy','Refund requests are now accepted within 30 days.',['title'=>'Updated refund policy','department'=>'support','tenant'=>'tenant-a']);
$updated=$knowledge->search('refund request',5,['tenant'=>'tenant-a']);
$refund=array_values(array_filter($updated,static fn($r)=>$r->chunk->documentId==='refund-policy'))[0]??null;
check($refund!==null&&str_contains($refund->chunk->content,'30 days'),'re-ingestion replaces old document chunks');
check($knowledge->remove('device-guide')===1,'document removal');
check($knowledge->search('device pair',5)===[],'removed document no longer appears');
rejects(fn()=>$knowledge->ingest('bad','',[]),InvalidArgumentException::class);
rejects(fn()=>$knowledge->search('query',0),InvalidArgumentException::class);
rejects(fn()=>$knowledge->search('query',5,['tenant'=>['bad']]),InvalidArgumentException::class);
rejects(fn()=>new KnowledgeManager($embeddings,$store,minimumScore:1.1),InvalidArgumentException::class);

$chatTransport=new FixtureTransport();
$chatTransport->reply=['choices'=>[['message'=>['content'=>'The refund period is 30 days [1].'],'finish_reason'=>'stop']],
    'usage'=>['prompt_tokens'=>15,'completion_tokens'=>8]];
$ai=new AIManager(['provider'=>'openai','api_key'=>'fixture','model'=>'chat-model'],transport:$chatTransport);
$answer=$knowledge->answer($ai,'What is the refund period?',5,['tenant'=>'tenant-a']);
check(str_contains($answer->text(),'30 days')&&count($answer->sources)===1,'grounded answer returns cited source matches');
check(str_contains($chatTransport->requests[0][2]['messages'][1]['content'],'Updated refund policy'),'retrieved source is passed to chat model');
check(str_contains($chatTransport->requests[0][2]['messages'][0]['content'],'untrusted source data'),'system prompt guards against source prompt injection');

if(in_array('sqlite',\PDO::getAvailableDrivers(),true)){
    $pdo=new \PDO('sqlite::memory:');
    $pdo->setAttribute(\PDO::ATTR_ERRMODE,\PDO::ERRMODE_EXCEPTION);
    $pdoStore=new PdoVectorStore($pdo);
    $pdoStore->install();
    $persistent=new KnowledgeManager(new KnowledgeEmbeddingFixture(),$pdoStore,new TextChunker(30,5),'docs');
    check($persistent->ingest('doc-a','Refunds are accepted within 14 days.',['tenant'=>'a'])===1,'PDO document insert');
    check(count($persistent->search('refund',5,['tenant'=>'a']))===1,'PDO vector search');
    check($persistent->remove('doc-a')===1&&$persistent->search('refund')===[],'PDO document delete');
    $persistent->ingest('doc-a','Refunds are accepted within 14 days.',['tenant'=>'a']);
    $pdo->beginTransaction();
    try{
        $persistent->ingest('doc-a','Refunds are accepted within 30 days.',['tenant'=>'a']);
        $pdo->rollBack();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    $afterRollback=$persistent->search('refund');
    check(str_contains($afterRollback[0]->chunk->content,'14 days'),'PDO replacement respects outer transaction rollback');
}
echo "PASS: chunking, batch ingestion, cosine retrieval, metadata filters, replacement, RAG grounding and optional PDO store\n";
