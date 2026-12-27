<?php
require dirname(__DIR__).'/vendor/autoload.php';
use Tihloh\Prefab\Logs\DTOs\LogEntry;
use Tihloh\Prefab\Logs\Support\AuditSnapshot;
use Tihloh\Prefab\Logs\Presenters\HumanLogPresenter;
$s=AuditSnapshot::capture('Staff','Summer event',['status'=>'active','password'=>'secret'],[],['status','password']);
$entry=new LogEntry('event.deleted','event',42,actorId:7,changes:LogEntry::changes($s['before'],$s['after']),snapshot:$s);
$row=LogEntry::fromArray($entry->toArray())->toArray();
$p=new HumanLogPresenter();
if ($p->present($row)['what']!=='Summer event' || $p->present($row)['who']!=='Staff' || isset($s['before']['password'])) throw new RuntimeException('Snapshot failed');
if ($p->present($row,fn()=> 'Protected')['who']!=='Protected') throw new RuntimeException('Privacy resolver failed');
if ($p->present(['action'=>'event.deleted','subject_type'=>'event','subject_id'=>42])['what']!=='event #42') throw new RuntimeException('Legacy fallback failed');
$trail=new \Tihloh\Prefab\Logs\Presenters\AuditTrailPresenter();
$restricted=$trail->present($row,false);
if ($restricted['subject']!=='Summer event' || isset($restricted['snapshot']) || isset($restricted['metadata'])) throw new RuntimeException('Restricted snapshot projection failed');
if ($trail->present($row,true)['snapshot']['subject_label']!=='Summer event') throw new RuntimeException('Authorized snapshot projection failed');
echo "PASS: audit snapshot round trip and historical labels\n";
