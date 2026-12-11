<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Providers;

use Tihloh\Prefab\AI\Request;
use Tihloh\Prefab\AI\Response;
use Tihloh\Prefab\AI\ProviderException;

final class OllamaProvider extends HttpProvider
{
    public function generate(Request $request): Response
    {
        $options = ['num_predict' => $request->maxOutputTokens];
        if ($request->temperature !== null) {
            $options['temperature'] = $request->temperature;
        }
        $data = $this->post([
            'model' => $request->model,
            'stream' => false,
            'options' => $options,
        ] + ToolProtocol::payload($request,true));
        if (($data['done'] ?? false) !== true) {
            throw new ProviderException('Ollama did not complete the response.');
        }
        $calls=ToolProtocol::calls($data['message']['tool_calls']??null,$request,true);
        return new Response(
            $calls ? (is_string($data['message']['content']??null)?$data['message']['content']:'') : $this->text($data['message']['content'] ?? null),
            'ollama',
            $this->stringOr($data['model'] ?? null, $request->model),
            $this->countTokens($data['prompt_eval_count'] ?? null),
            $this->countTokens($data['eval_count'] ?? null),
            $this->stringOr($data['done_reason'] ?? null),
            $calls
        );
    }
}
