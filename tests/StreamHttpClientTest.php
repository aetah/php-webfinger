<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Exception\WebFingerException;
use Aetah\WebFinger\Http\StreamHttpClient;
use PHPUnit\Framework\TestCase;

final class StreamHttpClientTest extends TestCase
{
    public function testGetParsesStatusAndHeadersFromHttpResponse(): void
    {
        $baseUrl = null;
        $server = $this->startHttpServer(<<<'PHP'
<?php
http_response_code(200);
header('Content-Type: application/jrd+json');
header('X-Test: alpha');
echo '{"subject":"acct:alice@example.com"}';
PHP);

        try {
            $baseUrl = $server['baseUrl'];
            $response = (new StreamHttpClient())->get($baseUrl . '/', ['Accept' => 'application/jrd+json']);

            self::assertSame(200, $response->statusCode);
            self::assertSame('{"subject":"acct:alice@example.com"}', $response->body);
            self::assertSame('application/jrd+json', $response->headers['content-type'] ?? null);
            self::assertSame('alpha', $response->headers['x-test'] ?? null);
        } finally {
            $this->stopHttpServer($server);
        }
    }

    public function testGetThrowsWhenHttpRequestFails(): void
    {
        $this->expectException(WebFingerException::class);

        (new StreamHttpClient())->get('http://127.0.0.1:65534/');
    }

    public function testGetUsesInjectedResponseHeadersProvider(): void
    {
        $server = $this->startHttpServer(<<<'PHP'
<?php
http_response_code(200);
echo 'ok';
PHP);

        try {
            $client = new StreamHttpClient(
                static fn (mixed $fallbackHeaders): array => [
                    'HTTP/1.1 204 No Content',
                    'X-Test: provided',
                ]
            );

            $response = $client->get($server['baseUrl'] . '/');

            self::assertSame(204, $response->statusCode);
            self::assertSame('provided', $response->headers['x-test'] ?? null);
        } finally {
            $this->stopHttpServer($server);
        }
    }

    public function testGetHandlesNonArrayInjectedResponseHeaders(): void
    {
        $server = $this->startHttpServer(<<<'PHP'
<?php
http_response_code(200);
echo 'ok';
PHP);

        try {
            $client = new StreamHttpClient(static fn (mixed $fallbackHeaders): string => 'not-an-array');
            $response = $client->get($server['baseUrl'] . '/');

            self::assertSame(0, $response->statusCode);
            self::assertSame([], $response->headers);
        } finally {
            $this->stopHttpServer($server);
        }
    }

    /**
     * @return array{process:resource,pipes:array<int,resource>,dir:string,baseUrl:string}
     */
    private function startHttpServer(string $routerContents): array
    {
        $dir = sys_get_temp_dir() . '/webfinger-http-' . bin2hex(random_bytes(6));
        mkdir($dir, 0777, true);

        $router = $dir . '/router.php';
        file_put_contents($router, $routerContents);

        $port = random_int(20000, 40000);
        $command = sprintf('php -S 127.0.0.1:%d %s', $port, escapeshellarg($router));
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptors, $pipes, $dir);
        self::assertNotFalse($process);

        $started = false;
        for ($i = 0; $i < 20; $i++) {
            usleep(100000);
            $socket = @fsockopen('127.0.0.1', $port);
            if (is_resource($socket)) {
                fclose($socket);
                $started = true;
                break;
            }
        }

        if (!$started) {
            $stderr = stream_get_contents($pipes[2]);
            $this->stopHttpServer([
                'process' => $process,
                'pipes' => $pipes,
                'dir' => $dir,
                'baseUrl' => sprintf('http://127.0.0.1:%d', $port),
            ]);
            self::fail('Failed to start local HTTP server: ' . $stderr);
        }

        return [
            'process' => $process,
            'pipes' => $pipes,
            'dir' => $dir,
            'baseUrl' => sprintf('http://127.0.0.1:%d', $port),
        ];
    }

    /**
     * @param array{process:resource,pipes:array<int,resource>,dir:string,baseUrl:string}|null $server
     */
    private function stopHttpServer(?array $server): void
    {
        if ($server === null) {
            return;
        }

        foreach ($server['pipes'] as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }

        if (is_resource($server['process'])) {
            proc_terminate($server['process']);
            proc_close($server['process']);
        }

        @unlink($server['dir'] . '/router.php');
        @rmdir($server['dir']);
    }
}
