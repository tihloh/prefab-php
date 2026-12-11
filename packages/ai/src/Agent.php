<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

/** Bounded, synchronous orchestration. The application owns authorization and persistence. */
final class Agent
{
    private string $instructions = '';
    /** @var array<string,Tool> */
    private array $tools = [];
    private int $maxRounds = 3;
    private int $maxCalls = 8;

    public function __construct(private readonly AIManager $ai, public readonly string $name)
    {
        if (trim($name)==='' || strlen($name)>128) throw new \InvalidArgumentException('Invalid agent name.');
    }

    public function instructions(string $instructions): self
    {
        $copy=clone $this;
        $copy->instructions=$instructions;
        return $copy;
    }

    /** @param list<Tool> $tools */
    public function tools(array $tools): self
    {
        if (!array_is_list($tools) || count($tools)>32) throw new \InvalidArgumentException('Invalid tool list.');
        $copy=clone $this;
        $copy->tools=[];
        foreach ($tools as $tool) {
            if (!$tool instanceof Tool || isset($copy->tools[$tool->name])) throw new \InvalidArgumentException('Invalid or duplicate tool.');
            $copy->tools[$tool->name]=$tool;
        }
        return $copy;
    }

    public function limits(int $rounds=3,int $calls=8): self
    {
        if ($rounds<1 || $rounds>5 || $calls<1 || $calls>16) throw new \InvalidArgumentException('Invalid agent limits.');
        $copy=clone $this;
        $copy->maxRounds=$rounds;
        $copy->maxCalls=$calls;
        return $copy;
    }

    public function ask(string $prompt): Response
    {
        return $this->chat([['role'=>'user','content'=>$prompt]]);
    }

    /** Accept only trusted application-selected user/assistant text history. */
    public function chat(array $history): Response
    {
        if (!array_is_list($history) || !$history) throw new \InvalidArgumentException('Agent history required.');
        foreach ($history as $m) {
            if (!is_array($m) || !in_array($m['role']??null,['user','assistant'],true) || array_key_exists('tool_calls',$m)) {
                throw new \InvalidArgumentException('Agent accepts user/assistant text history only.');
            }
        }
        $messages=$history;
        if (trim($this->instructions)!=='') array_unshift($messages,['role'=>'system','content'=>$this->instructions]);
        $tools=array_values($this->tools);
        $calls=0;$rounds=0;$input=0;$output=0;$seen=[];
        while (true) {
            $reply=$this->ai->chat($messages,tools:$tools);
            $input=$input===null || $reply->inputTokens===null ? null : $input+$reply->inputTokens;
            $output=$output===null || $reply->outputTokens===null ? null : $output+$reply->outputTokens;
            if ($reply->toolCalls===[]) return new Response($reply->text(),$reply->provider,$reply->model,$input,$output,$reply->finishReason);
            if (++$rounds>$this->maxRounds || !array_is_list($reply->toolCalls) || count($reply->toolCalls)>8
                || $calls+count($reply->toolCalls)>$this->maxCalls) {
                throw new ProviderException('Agent tool execution limit reached.');
            }
            // Check the entire batch before executing any handler.
            foreach ($reply->toolCalls as $call) {
                if (!$call instanceof ToolCall || !isset($this->tools[$call->name]) || isset($seen[$call->id])) {
                    throw new ProviderException('Unknown or repeated AI tool call.');
                }
                $this->tools[$call->name]->validate($call);
                $seen[$call->id]=true;
            }
            $calls+=count($reply->toolCalls);
            $messages[]=['role'=>'assistant','content'=>$reply->text(),'tool_calls'=>$reply->toolCalls];
            foreach ($reply->toolCalls as $call) {
                $messages[]=['role'=>'tool','name'=>$call->name,'tool_call_id'=>$call->id,
                    'content'=>$this->tools[$call->name]->execute($call)];
            }
        }
    }
}
