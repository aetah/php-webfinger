<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Http;

use Aetah\WebFinger\Contract\HttpClientInterface;
use Aetah\WebFinger\Exception\WebFingerException;
use Aetah\WebFinger\Model\HttpResponse;

function resolveResponseHeaders(mixed $wrapperData): mixed
{
    return $wrapperData;
}

final class StreamHttpClient implements HttpClientInterface
{
    /**
     * @var \Closure(mixed):mixed
     */
    private readonly \Closure $responseHeadersProvider;

    public function __construct(?callable $responseHeadersProvider = null)
    {
        if ($responseHeadersProvider !== null) {
            $this->responseHeadersProvider = \Closure::fromCallable($responseHeadersProvider);

            return;
        }

        $this->responseHeadersProvider = \Closure::fromCallable(__NAMESPACE__ . '\resolveResponseHeaders');
    }

    /**
     * @param array<string, string> $headers
     */
    public function get(string $url, array $headers = []): HttpResponse
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = sprintf('%s: %s', $name, $value);
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headerLines),
                'ignore_errors' => true,
            ],
        ]);

        $stream = @fopen($url, 'rb', false, $context);
        if (!is_resource($stream)) {
            throw new WebFingerException(sprintf('HTTP request failed for URL: %s', $url));
        }

        $body = stream_get_contents($stream);
        $meta = stream_get_meta_data($stream);
        fclose($stream);

        if (!is_string($body)) {
            throw new WebFingerException(sprintf('HTTP request failed for URL: %s', $url));
        }

        $responseHeaderLines = $this->normalizeResponseHeaderLines(
            ($this->responseHeadersProvider)($meta['wrapper_data'] ?? null)
        );

        $statusCode = $this->extractStatusCode($responseHeaderLines);
        $responseHeaders = $this->extractHeaders($responseHeaderLines);

        return new HttpResponse($statusCode, $body, $responseHeaders);
    }

    /**
     * @param mixed $headers
     * @return list<string>
     */
    private function normalizeResponseHeaderLines(mixed $headers): array
    {
        if (!is_array($headers)) {
            return [];
        }

        $normalized = [];
        foreach ($headers as $header) {
            if (is_string($header)) {
                $normalized[] = $header;
            }
        }

        return $normalized;
    }

    /**
     * @param list<string> $headers
     */
    private function extractStatusCode(array $headers): int
    {
        foreach ($headers as $line) {
            if (preg_match('/^HTTP\/\d+(?:\.\d+)?\s+(\d{3})\b/', $line, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return 0;
    }

    /**
     * @param list<string> $headerLines
     *
     * @return array<string, string>
     */
    private function extractHeaders(array $headerLines): array
    {
        $headers = [];
        foreach ($headerLines as $line) {
            $parts = explode(':', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
        }

        return $headers;
    }
}
