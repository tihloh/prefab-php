<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

/** A server-registered, application-authorized function. Flat scalar arguments only. */
final class Tool
{
    private readonly \Closure $handler;
    private readonly \Closure $authorize;

    /**
     * @param array<string,string> $parameters Required parameter name => scalar JSON type
     * @param callable(array):mixed $handler
     * @param callable(array):bool $authorize Must use trusted application context, not model claims.
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly array $parameters,
        callable $handler,
        callable $authorize
    ) {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,63}$/D', $name)
            || trim($description) === '' || strlen($description) > 2048 || count($parameters) > 32) {
            throw new \InvalidArgumentException('Invalid tool definition.');
        }
        foreach ($parameters as $key => $type) {
            if (!is_string($key) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/D', $key)
                || !in_array($type, ['string','integer','number','boolean'], true)) {
                throw new \InvalidArgumentException('Invalid tool parameter definition.');
            }
        }
        $this->handler = \Closure::fromCallable($handler);
        $this->authorize = \Closure::fromCallable($authorize);
    }

    public function definition(): array
    {
        $properties = [];
        foreach ($this->parameters as $name => $type) $properties[$name] = ['type'=>$type];
        return ['type'=>'function','function'=>[
            'name'=>$this->name,'description'=>$this->description,
            'parameters'=>['type'=>'object','properties'=>(object)$properties,
                'required'=>array_keys($properties),'additionalProperties'=>false]
        ]];
    }

    /** Validate the requested arguments without running the handler. */
    public function validate(ToolCall $call): void
    {
        $args = $call->arguments;
        if ($call->name !== $this->name || count($args) !== count($this->parameters)) {
            throw new ProviderException('Invalid tool arguments.');
        }
        foreach ($this->parameters as $name => $type) {
            if (!array_key_exists($name,$args)) throw new ProviderException('Missing tool argument.');
            $v = $args[$name];
            $valid = match ($type) {
                'string' => is_string($v) && strlen($v) <= 8192 && preg_match('//u',$v),
                'integer' => is_int($v),
                'number' => (is_int($v) || is_float($v)) && is_finite((float)$v),
                'boolean' => is_bool($v),
            };
            if (!$valid) throw new ProviderException('Invalid tool argument type.');
        }
    }

    public function execute(ToolCall $call): string
    {
        $this->validate($call);
        try {
            $allowed = ($this->authorize)($call->arguments);
        } catch (\Throwable) {
            throw new ProviderException('Tool authorization failed.');
        }
        if ($allowed !== true) throw new ProviderException('Tool access denied.');
        try {
            $result = ($this->handler)($call->arguments);
            $encoded = json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE, 32);
        } catch (\Throwable) {
            throw new ProviderException('Tool execution failed.');
        }
        if (strlen($encoded) > 32768) throw new ProviderException('Tool result exceeds the byte limit.');
        return $encoded;
    }
}
