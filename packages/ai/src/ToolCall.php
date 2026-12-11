<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

/** Model-generated data, never an executable callable. */
final class ToolCall
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly array $arguments
    ) {
        if (!preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $id)
            || !preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,63}$/D', $name)
            || ($arguments !== [] && array_is_list($arguments))
            || strlen(json_encode((object)$arguments, JSON_THROW_ON_ERROR)) > 16384) {
            throw new ProviderException('Invalid AI tool call.');
        }
    }
}
