<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Providers;

use Tihloh\Prefab\AI\Request;
use Tihloh\Prefab\AI\Response;

final class OpenAIProvider extends HttpProvider
{
    public function generate(Request $request): Response
    {
        $payload = [
            'model' => $request->model,
            'max_completion_tokens' => $request->maxOutputTokens,
            'stream' => false,
            'store' => false,
        ];
        if ($request->temperature !== null) {
            $payload['temperature'] = $request->temperature;
        }
        $data = $this->post($payload + ToolProtocol::payload($request));
        $choice = $data['choices'][0] ?? [];
        $calls=ToolProtocol::calls($choice['message']['tool_calls']??null,$request);
        if ($calls && ($choice['finish_reason']??null)!=='tool_calls') throw new \Tihloh\Prefab\AI\ProviderException('Incomplete AI tool call.');
        return new Response(
            $calls ? (is_string($choice['message']['content']??null)?$choice['message']['content']:'') : $this->text($choice['message']['content'] ?? null),
            'openai',
            $this->stringOr($data['model'] ?? null, $request->model),
            $this->countTokens($data['usage']['prompt_tokens'] ?? null),
            $this->countTokens($data['usage']['completion_tokens'] ?? null),
            $this->stringOr($choice['finish_reason'] ?? null),
            $calls
        );
    }
}
