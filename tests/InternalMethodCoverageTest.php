<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Exception\InvalidResourceDescriptor;
use Aetah\WebFinger\Http\StreamHttpClient;
use Aetah\WebFinger\Service\JrdParser;
use PHPUnit\Framework\TestCase;

final class InternalMethodCoverageTest extends TestCase
{
    public function testStreamHttpClientNormalizesHeadersAndSkipsNonStrings(): void
    {
        $normalized = $this->invokeMethod(
            new StreamHttpClient(),
            'normalizeResponseHeaderLines',
            [['HTTP/1.1 200 OK', 123, 'Content-Type: application/json']]
        );

        self::assertSame(
            ['HTTP/1.1 200 OK', 'Content-Type: application/json'],
            $normalized
        );
    }

    public function testStreamHttpClientNormalizesNonArrayHeadersToEmptyList(): void
    {
        $normalized = $this->invokeMethod(
            new StreamHttpClient(),
            'normalizeResponseHeaderLines',
            ['not-an-array']
        );

        self::assertSame([], $normalized);
    }

    public function testStreamHttpClientReturnsZeroStatusWhenNoStatusLineExists(): void
    {
        $status = $this->invokeMethod(
            new StreamHttpClient(),
            'extractStatusCode',
            [['Content-Type: application/json']]
        );

        self::assertSame(0, $status);
    }

    public function testStreamHttpClientSkipsMalformedHeaderLines(): void
    {
        $headers = $this->invokeMethod(
            new StreamHttpClient(),
            'extractHeaders',
            [['HTTP/1.1 200 OK', 'Content-Type: application/json', 'X-Test: alpha']]
        );

        self::assertSame(
            [
                'content-type' => 'application/json',
                'x-test' => 'alpha',
            ],
            $headers
        );
    }

    public function testJrdParserRejectsLinkPropertiesWithNonStringKey(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'links' => [[
                'rel' => 'self',
                'href' => 'https://example.com/@alice',
                'properties' => [0 => 'bad-key'],
            ]],
        ]);
    }

    public function testJrdParserRejectsEmptyAliasEntry(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'aliases' => [''],
        ]);
    }

    public function testJrdParserRejectsInvalidLinkType(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'links' => [[
                'rel' => 'self',
                'href' => 'https://example.com/@alice',
                'type' => '',
            ]],
        ]);
    }

    public function testResourceHostExtractorRejectsEmptyNormalizedHost(): void
    {
        $this->expectException(\Aetah\WebFinger\Exception\InvalidResource::class);

        $this->invokeMethod(
            new \Aetah\WebFinger\Service\ResourceHostExtractor(),
            'normalizeHost',
            ['   ']
        );
    }

    /**
     * @param list<mixed> $arguments
     */
    private function invokeMethod(object $object, string $method, array $arguments): mixed
    {
        $reflection = new \ReflectionObject($object);
        $methodReflection = $reflection->getMethod($method);

        return $methodReflection->invokeArgs($object, $arguments);
    }
}
