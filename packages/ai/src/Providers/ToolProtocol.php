<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Providers;

use Tihloh\Prefab\AI\ProviderException;
use Tihloh\Prefab\AI\Request;
use Tihloh\Prefab\AI\Tool;
use Tihloh\Prefab\AI\ToolCall;

final class ToolProtocol
{
    public static function payload(Request $request, bool $ollama = false): array
    {
        $messages=[];
        foreach ($request->messages as $message) {
            if ($message['role']==='tool') {
                $messages[]=['role'=>'tool','content'=>$message['content']]+($ollama?['tool_name'=>$message['name']]:['tool_call_id'=>$message['tool_call_id']]);
            } elseif (isset($message['tool_calls'])) {
                $calls=[];
                foreach ($message['tool_calls'] as $index=>$call) {
                    $args=(object)$call->arguments;$function=['name'=>$call->name,'arguments'=>$ollama?$args:json_encode($args,JSON_THROW_ON_ERROR)];
                    if ($ollama) $function['index']=$index;
                    $calls[]=['type'=>'function','function'=>$function]+($ollama?[]:['id'=>$call->id]);
                }
                $messages[]=['role'=>'assistant','content'=>$message['content'],'tool_calls'=>$calls];
            } elseif (is_array($message['content'])) {
                if ($ollama) {
                    $text='';$images=[];
                    foreach ($message['content'] as $part) {
                        if ($part['type']==='text') $text.=$part['text'];
                        else $images[]=$part['image']->base64();
                    }
                    $messages[]=['role'=>'user','content'=>$text,'images'=>$images];
                } else {
                    $parts=[];
                    foreach ($message['content'] as $part) {
                        $parts[]=$part['type']==='text'
                            ? ['type'=>'text','text'=>$part['text']]
                            : ['type'=>'image_url','image_url'=>['url'=>$part['image']->dataUri(),'detail'=>'auto']];
                    }
                    $messages[]=['role'=>'user','content'=>$parts];
                }
            } else $messages[]=$message;
        }
        $payload=['messages'=>$messages];
        if ($request->tools!==[]) $payload['tools']=array_map(static fn(Tool $tool)=>$tool->definition(),$request->tools);
        return $payload;
    }

    public static function calls(mixed $raw, Request $request, bool $ollama = false): array
    {
        if ($raw===null||$raw===[]) return [];
        if ($request->tools===[]||!is_array($raw)||!array_is_list($raw)||count($raw)>8) throw new ProviderException('Unexpected or excessive AI tool calls.');
        $calls=[];$ids=[];
        foreach ($raw as $item) {
            if (!is_array($item)||($item['type']??'function')!=='function'||!is_array($item['function']??null)) throw new ProviderException('Invalid AI tool call format.');
            $function=$item['function'];$name=$function['name']??null;$id=$ollama?'ollama_'.bin2hex(random_bytes(12)):($item['id']??null);$args=$function['arguments']??null;
            if (!$ollama) {
                if (!is_string($args)||strlen($args)>16384) throw new ProviderException('Invalid AI tool arguments.');
                try {$decoded=json_decode($args,false,16,JSON_THROW_ON_ERROR);} catch (\JsonException) {throw new ProviderException('Invalid AI tool argument JSON.');}
                if (!$decoded instanceof \stdClass) throw new ProviderException('Tool arguments must be an object.');
                $args=(array)$decoded;
            }
            if (!is_string($id)||!is_string($name)||!is_array($args)||isset($ids[$id])) throw new ProviderException('Invalid or duplicate AI tool call.');
            $calls[]=new ToolCall($id,$name,$args);$ids[$id]=true;
        }
        return $calls;
    }
}
