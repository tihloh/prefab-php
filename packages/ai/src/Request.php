<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

final class Request
{
    public readonly array $messages;

    public function __construct(
        public readonly string $model,
        array $messages,
        public readonly int $maxOutputTokens = 1024,
        public readonly ?float $temperature = null,
        public readonly array $tools = []
    ) {
        if (trim($model) === '' || strlen($model) > 256 || preg_match('/[\x00-\x1f\x7f]/', $model)) {
            throw new \InvalidArgumentException('Invalid AI model.');
        }
        if (!array_is_list($messages) || !$messages || count($messages) > 200) {
            throw new \InvalidArgumentException('Supply 1 to 200 messages.');
        }
        if (!array_is_list($tools) || count($tools)>32) throw new \InvalidArgumentException('Invalid tool list.');
        $names = [];
        foreach ($tools as $tool) {
            if (!$tool instanceof Tool || isset($names[$tool->name])) throw new \InvalidArgumentException('Invalid or duplicate tool.');
            $names[$tool->name]=true;
        }
        $bytes = 0;
        $normalized = [];
        $pending = [];
        $seen = [];
        foreach ($messages as $message) {
            if (!is_array($message) || !is_string($message['content']??null) || !preg_match('//u',$message['content'])) {
                throw new \InvalidArgumentException('Invalid text message.');
            }
            $role=$message['role']??null;
            $content=$message['content'];
            $entry=['role'=>$role,'content'=>$content];
            if ($role==='tool') {
                $id=$message['tool_call_id']??null;
                $name=$message['name']??null;
                if (!$tools || !is_string($id) || !isset($pending[$id]) || $pending[$id]!==$name || $content==='') {
                    throw new \InvalidArgumentException('Invalid tool result transcript.');
                }
                unset($pending[$id]);
                $entry+=['tool_call_id'=>$id,'name'=>$name];
            } elseif ($role==='assistant' && isset($message['tool_calls'])) {
                $calls=$message['tool_calls'];
                if (!$tools || $pending || !is_array($calls) || !array_is_list($calls) || !$calls || count($calls)>8) {
                    throw new \InvalidArgumentException('Invalid assistant tool transcript.');
                }
                foreach ($calls as $call) {
                    if (!$call instanceof ToolCall || isset($seen[$call->id]) || !isset($names[$call->name])) {
                        throw new \InvalidArgumentException('Invalid transcript tool call.');
                    }
                    $pending[$call->id]=$call->name;
                    $seen[$call->id]=true;
                    $bytes+=strlen(json_encode($call->arguments,JSON_THROW_ON_ERROR));
                }
                $entry['tool_calls']=$calls;
            } elseif ($pending || !in_array($role,['system','user','assistant'],true) || trim($content)==='') {
                throw new \InvalidArgumentException('Invalid text message.');
            }
            $bytes+=strlen($content);
            if ($bytes>512*1024) throw new \InvalidArgumentException('AI context exceeds the byte limit.');
            $normalized[]=$entry;
        }
        if ($pending) throw new \InvalidArgumentException('Missing tool results.');
        if ($maxOutputTokens < 1 || $maxOutputTokens > 65536) {
            throw new \InvalidArgumentException('Invalid output token limit.');
        }
        if ($temperature !== null && (!is_finite($temperature) || $temperature < 0 || $temperature > 2)) {
            throw new \InvalidArgumentException('Invalid temperature.');
        }
        $this->messages = $normalized;
    }
}
