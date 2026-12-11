<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Transport;

use Tihloh\Prefab\AI\Contracts\TransportInterface;
use Tihloh\Prefab\AI\ProviderException;

final class CurlTransport implements TransportInterface
{
    public function __construct(
        private readonly int $timeout = 60,
        private readonly int $connectTimeout = 10,
        private readonly int $maxResponseBytes = 2 * 1024 * 1024
    ) {
        if ($timeout < 1 || $timeout > 300 || $connectTimeout < 1 || $connectTimeout > $timeout
            || $maxResponseBytes < 1024 || $maxResponseBytes > 16 * 1024 * 1024) {
            throw new \InvalidArgumentException('Invalid AI transport limits.');
        }
    }

    public function post(string $url, #[\SensitiveParameter] array $headers, #[\SensitiveParameter] array $payload): array
    {
        if (!function_exists('curl_init')) {
            throw new ProviderException('PHP cURL is required for the default AI transport.');
        }
        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if (strlen($body) > 1024 * 1024) {
            throw new ProviderException('AI request exceeds the transport limit.');
        }
        $headerLines = ['Content-Type: application/json', 'Accept: application/json'];
        foreach ($headers as $name => $value) {
            if (!preg_match('/^[A-Za-z0-9-]+$/D', $name) || preg_match('/[\r\n]/', $value)) {
                throw new \InvalidArgumentException('Invalid AI HTTP header.');
            }
            $headerLines[] = $name . ': ' . $value;
        }
        $curl = curl_init($url);
        if ($curl === false) {
            throw new ProviderException('Unable to initialize AI transport.');
        }
        $response = '';
        $tooLarge = false;
        try {
            $configured = curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use (&$response, &$tooLarge): int {
                    if (strlen($response) + strlen($chunk) > $this->maxResponseBytes) {
                        $tooLarge = true;
                        return 0;
                    }
                    $response .= $chunk;
                    return strlen($chunk);
                },
            ]);
            if (!$configured) {
                throw new ProviderException('Unable to configure AI transport.');
            }
            $ok = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } finally {
            curl_close($curl);
        }
        if ($tooLarge) {
            throw new ProviderException('AI response exceeds the transport limit.');
        }
        if ($ok === false) {
            throw new ProviderException('AI provider connection failed or timed out.', null, true);
        }
        if ($status < 200 || $status >= 300) {
            throw new ProviderException('AI provider rejected the request (HTTP ' . $status . ').', $status,
                $status === 408 || $status === 429 || $status >= 500);
        }
        try {
            $decoded = json_decode($response, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ProviderException('AI provider returned invalid JSON.');
        }
        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new ProviderException('AI provider returned an invalid response.');
        }
        return $decoded;
    }
}
