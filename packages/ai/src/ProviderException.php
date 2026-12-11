<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

/** Never expose provider bodies, credentials or prompts through errors. */
final class ProviderException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly bool $retryable = false
    ) {
        parent::__construct($message);
    }
}
