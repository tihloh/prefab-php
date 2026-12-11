<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Knowledge\Stores;
use PDO;
use RuntimeException;
use Throwable;
use InvalidArgumentException;
use Tihloh\Prefab\AI\Knowledge\Contracts\VectorStoreInterface;
use Tihloh\Prefab\AI\Knowledge\KnowledgeChunk;
use Tihloh\Prefab\AI\Knowledge\KnowledgeSearchResult;
use Tihloh\Prefab\AI\Knowledge\VectorMath;
final class PdoVectorStore implements VectorStoreInterface
{
    public function __construct(private readonly PDO $pdo,private readonly string $table='prefab_ai_knowledge_chunks')
    {
        if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,49}$/D',$table)) throw new InvalidArgumentException('Invalid knowledge table name.');
    }
    public function install(): void
    {
        $driver=strtolower((string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME));$table=$this->tableSql();
        $types=match($driver){
            'mysql'=>['id'=>'CHAR(64)','collection'=>'VARCHAR(120)','document'=>'VARCHAR(191)','content'=>'LONGTEXT','metadata'=>'LONGTEXT','model'=>'VARCHAR(255)','embedding'=>'LONGTEXT','created'=>'TIMESTAMP'],
            'sqlite'=>['id'=>'TEXT','collection'=>'TEXT','document'=>'TEXT','content'=>'TEXT','metadata'=>'TEXT','model'=>'TEXT','embedding'=>'TEXT','created'=>'TEXT'],
            'pgsql'=>['id'=>'VARCHAR(64)','collection'=>'VARCHAR(120)','document'=>'VARCHAR(191)','content'=>'TEXT','metadata'=>'TEXT','model'=>'VARCHAR(255)','embedding'=>'TEXT','created'=>'TIMESTAMP'],
            default=>throw new RuntimeException('PDO knowledge storage supports MySQL, SQLite and PostgreSQL.')
        };
        $sql='CREATE TABLE IF NOT EXISTS '.$table.' ('
            .'id '.$types['id'].' NOT NULL PRIMARY KEY,'
            .'collection '.$types['collection'].' NOT NULL,'
            .'document_id '.$types['document'].' NOT NULL,'
            .'chunk_index INTEGER NOT NULL,'
            .'content '.$types['content'].' NOT NULL,'
            .'metadata '.$types['metadata'].' NOT NULL,'
            .'embedding_model '.$types['model'].' NOT NULL,'
            .'embedding '.$types['embedding'].' NOT NULL,'
            .'created_at '.$types['created'].' NOT NULL DEFAULT CURRENT_TIMESTAMP'
            .')';
        if($this->pdo->exec($sql)===false) throw new RuntimeException('Unable to create the knowledge chunks table.');
        $index='idx_prefab_ai_kb_'.substr(hash('sha256',$this->table),0,8);$quotedIndex=$this->quote($index);
        if($driver==='mysql'){
            $check=$this->pdo->prepare('SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=:table AND index_name=:name');
            $check->execute(['table'=>$this->table,'name'=>$index]);
            if($check->fetchColumn()===false&&$this->pdo->exec('CREATE INDEX '.$quotedIndex.' ON '.$table.' (collection,embedding_model)')===false) throw new RuntimeException('Unable to create the knowledge lookup index.');
        }else{
            if($this->pdo->exec('CREATE INDEX IF NOT EXISTS '.$quotedIndex.' ON '.$table.' (collection,embedding_model)')===false) throw new RuntimeException('Unable to create the knowledge lookup index.');
        }
    }
    public function replaceDocument(string $collection,string $documentId,array $chunks): void
    {
        if(!array_is_list($chunks)) throw new InvalidArgumentException('Knowledge chunks must be a list.');
        foreach($chunks as $chunk) if(!$chunk instanceof KnowledgeChunk||$chunk->collection!==$collection||$chunk->documentId!==$documentId) throw new InvalidArgumentException('Chunk does not belong to the replaced document.');
        $ownsTransaction=!$this->pdo->inTransaction();$savepoint='prefab_ai_kb_'.bin2hex(random_bytes(4));
        if($ownsTransaction&&!$this->pdo->beginTransaction()) throw new RuntimeException('Unable to begin knowledge replacement transaction.');
        if(!$ownsTransaction&&$this->pdo->exec('SAVEPOINT '.$savepoint)===false) throw new RuntimeException('Unable to create knowledge replacement savepoint.');
        try{
            $delete=$this->pdo->prepare('DELETE FROM '.$this->tableSql().' WHERE collection=:collection AND document_id=:document');
            if(!$delete->execute(['collection'=>$collection,'document'=>$documentId])) throw new RuntimeException('Unable to replace existing knowledge chunks.');
            $insert=$this->pdo->prepare('INSERT INTO '.$this->tableSql().' (id,collection,document_id,chunk_index,content,metadata,embedding_model,embedding) VALUES (:id,:collection,:document,:chunk_index,:content,:metadata,:model,:embedding)');
            foreach($chunks as $chunk){
                $ok=$insert->execute([
                    'id'=>$chunk->id,'collection'=>$chunk->collection,'document'=>$chunk->documentId,'chunk_index'=>$chunk->index,
                    'content'=>$chunk->content,'metadata'=>json_encode($chunk->metadata,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
                    'model'=>$chunk->embeddingModel,'embedding'=>json_encode($chunk->embedding,JSON_THROW_ON_ERROR),
                ]);
                if(!$ok) throw new RuntimeException('Unable to insert a knowledge chunk.');
            }
            if($ownsTransaction) $this->pdo->commit();
            elseif($this->pdo->exec('RELEASE SAVEPOINT '.$savepoint)===false) throw new RuntimeException('Unable to release knowledge replacement savepoint.');
        }catch(Throwable $e){
            if($ownsTransaction&&$this->pdo->inTransaction()) $this->pdo->rollBack();
            elseif($this->pdo->inTransaction()){
                $this->pdo->exec('ROLLBACK TO SAVEPOINT '.$savepoint);
                $this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);
            }
            throw $e;
        }
    }
    public function deleteDocument(string $collection,string $documentId): int
    {
        $statement=$this->pdo->prepare('DELETE FROM '.$this->tableSql().' WHERE collection=:collection AND document_id=:document');
        if(!$statement->execute(['collection'=>$collection,'document'=>$documentId])) throw new RuntimeException('Unable to delete knowledge document.');
        return $statement->rowCount();
    }
    public function search(string $collection,string $embeddingModel,array $queryVector,int $limit=5,array $filters=[]): array
    {
        if($limit<1||$limit>100) throw new InvalidArgumentException('Search limit must be between 1 and 100.');
        $queryVector=VectorMath::normalize($queryVector);
        $statement=$this->pdo->prepare('SELECT id,document_id,chunk_index,content,metadata,embedding_model,embedding FROM '.$this->tableSql().' WHERE collection=:collection AND embedding_model=:model');
        if(!$statement->execute(['collection'=>$collection,'model'=>$embeddingModel])) throw new RuntimeException('Unable to search knowledge chunks.');
        $results=[];
        foreach($statement->fetchAll(PDO::FETCH_ASSOC) as $row){
            $metadata=json_decode((string)$row['metadata'],true,32,JSON_THROW_ON_ERROR);
            $vector=json_decode((string)$row['embedding'],true,16,JSON_THROW_ON_ERROR);
            if(!is_array($metadata)||!is_array($vector)||!self::matches($metadata,$filters)) continue;
            $chunk=new KnowledgeChunk((string)$row['id'],$collection,(string)$row['document_id'],(int)$row['chunk_index'],
                (string)$row['content'],$metadata,(string)$row['embedding_model'],$vector);
            $results[]=new KnowledgeSearchResult($chunk,VectorMath::cosine($queryVector,$chunk->embedding));
        }
        usort($results,static fn(KnowledgeSearchResult $a,KnowledgeSearchResult $b): int => ($b->score<=>$a->score)?:strcmp($a->chunk->id,$b->chunk->id));
        return array_slice($results,0,$limit);
    }
    private function tableSql(): string { return $this->quote($this->table); }
    private function quote(string $identifier): string
    {
        $driver=strtolower((string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        return $driver==='mysql'?chr(96).$identifier.chr(96):'"'.$identifier.'"';
    }
    private static function matches(array $metadata,array $filters): bool
    {
        foreach($filters as $key=>$value) if(!array_key_exists($key,$metadata)||$metadata[$key]!==$value) return false;
        return true;
    }
}
