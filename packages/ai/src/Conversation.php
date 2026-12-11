<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

/** Request-local, explicit context. No database or automatic persistence. */
final class Conversation
{
    private array $messages = [];

    public function __construct(private readonly AIManager $ai, private readonly ?string $instructions = null)
    {
        $this->reset();
    }

    public function ask(string $prompt): Response
    {
        $next = $this->messages;
        $next[] = ['role'=>'user','content'=>$prompt];
        // Commit history only after a successful response.
        $response = $this->ai->chat($next);
        $next[] = ['role'=>'assistant','content'=>$response->text()];
        $this->messages = $next;
        return $response;
    }

    public function messages(): array
    {
        return $this->messages;
    }

    public function reset(): void
    {
        $this->messages = $this->instructions !== null && trim($this->instructions) !== ''
            ? [['role'=>'system','content'=>$this->instructions]] : [];
    }
}
