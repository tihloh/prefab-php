<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Providers;

use Tihloh\Prefab\AI\Contracts\ProviderInterface;
use Tihloh\Prefab\AI\Contracts\TransportInterface;
use Tihloh\Prefab\AI\ProviderException;

abstract class HttpProvider implements ProviderInterface
{
    protected readonly string $endpoint;
    private readonly array $headers;

    public function __construct(
        string $endpoint,
        #[\SensitiveParameter] string $apiKey,
        private readonly TransportInterface $transport,
        bool $allowHttp = false
    ) {
        $url = parse_url($endpoint);
        $scheme = strtolower($url['scheme'] ?? '');
        $host = strtolower($url['host'] ?? '');
        if (!$url || !in_array($scheme, ['https', 'http'], true) || $host === ''
            || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
            || preg_match('/[\x00-\x20\x7f]/', $endpoint)) {
            throw new \InvalidArgumentException('Invalid AI endpoint.');
        }
        $local = in_array($host, ['localhost','127.0.0.1','[::1]'], true);
        if ($scheme === 'http' && (!$local && !$allowHttp || $apiKey !== '')) {
            throw new \InvalidArgumentException('AI requires HTTPS for credentials and nonlocal endpoints unless HTTP is explicitly enabled without credentials.');
        }
        if (preg_match('/[\x00-\x20\x7f]/', $apiKey)) {
            throw new \InvalidArgumentException('Invalid AI credential.');
        }
        $this->endpoint = $endpoint;
        $this->headers = $apiKey === '' ? [] : ['Authorization' => 'Bearer ' . $apiKey];
    }

    protected function post(array $payload): array
    {
        $result = $this->transport->post($this->endpoint, $this->headers, $payload);
        if (isset($result['error'])) {
            throw new ProviderException('AI provider reported an error.');
        }
        return $result;
    }

    protected function countTokens(mixed $value): ?int
    {
        return is_int($value) && $value >= 0 ? $value : null;
    }

    protected function text(mixed $value): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new ProviderException('AI provider returned no text; the result may require an unsupported capability.');
        }
        return $value;
    }

    protected function stringOr(mixed $value, ?string $fallback = null): ?string
    {
        return is_string($value) && $value !== '' ? $value : $fallback;
    }
}
