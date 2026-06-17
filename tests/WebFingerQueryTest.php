<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Contract\HttpClientInterface;
use Aetah\WebFinger\Exception\WebFingerException;
use Aetah\WebFinger\Model\HttpResponse;
use Aetah\WebFinger\WebFinger;
use PHPUnit\Framework\TestCase;

final class WebFingerQueryTest extends TestCase
{
    public function testQueryParsesSuccessfulResponse(): void
    {
        $webFinger = new WebFinger();
        $client = new class implements HttpClientInterface {
            public function get(string $url, array $headers = []): HttpResponse
            {
                return new HttpResponse(
                    200,
                    json_encode([
                        'subject' => 'acct:alice@example.com',
                        'links' => [[
                            'rel' => 'http://openid.net/specs/connect/1.0/issuer',
                            'href' => 'https://issuer.example',
                        ]],
                    ], JSON_THROW_ON_ERROR)
                );
            }
        };

        $descriptor = $webFinger->query('acct:alice@example.com', $client);

        self::assertSame('acct:alice@example.com', $descriptor->subject);
        self::assertSame('https://issuer.example', $descriptor->links[0]->href);
    }

    public function testQuerySendsExpectedAcceptHeader(): void
    {
        $webFinger = new WebFinger();
        $client = new class implements HttpClientInterface {
            public function get(string $url, array $headers = []): HttpResponse
            {
                TestCase::assertSame(
                    ['Accept' => 'application/jrd+json, application/json'],
                    $headers
                );

                return new HttpResponse(
                    200,
                    '{"subject":"acct:alice@example.com","links":[{"rel":"self","href":"https://example.com/@alice"}]}'
                );
            }
        };

        $descriptor = $webFinger->query('acct:alice@example.com', $client);

        self::assertSame('acct:alice@example.com', $descriptor->subject);
    }

    public function testQueryRejectsNonSuccessfulStatus(): void
    {
        $this->expectException(WebFingerException::class);

        $webFinger = new WebFinger();
        $client = new class implements HttpClientInterface {
            public function get(string $url, array $headers = []): HttpResponse
            {
                return new HttpResponse(404, '{"error":"not found"}');
            }
        };

        $webFinger->query('acct:alice@example.com', $client);
    }

    public function testParseResourceDescriptorDelegatesToJrdParser(): void
    {
        $descriptor = (new WebFinger())->parseResourceDescriptor([
            'subject' => 'acct:alice@example.com',
            'links' => [[
                'rel' => 'self',
                'template' => 'https://example.com/{uri}',
            ]],
        ]);

        self::assertSame('acct:alice@example.com', $descriptor->subject);
        self::assertSame('https://example.com/{uri}', $descriptor->links[0]->template);
    }
}
