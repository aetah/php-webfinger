<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Exception\InvalidResource;
use Aetah\WebFinger\Service\ResourceHostExtractor;
use PHPUnit\Framework\TestCase;

final class ResourceHostExtractorTest extends TestCase
{
    public function testExtractsNormalizedHostFromBareAccountResource(): void
    {
        $host = (new ResourceHostExtractor())->extract('Alice@Example.COM');

        self::assertSame('example.com', $host);
    }

    public function testExtractsNormalizedHostFromUriResource(): void
    {
        $host = (new ResourceHostExtractor())->extract('https://Issuer.Example/tenant/alice');

        self::assertSame('issuer.example', $host);
    }

    public function testRejectsEmptyResource(): void
    {
        $this->expectException(InvalidResource::class);

        (new ResourceHostExtractor())->extract('   ');
    }

    public function testRejectsUnsupportedCharactersInHost(): void
    {
        $this->expectException(InvalidResource::class);

        (new ResourceHostExtractor())->extract('acct:alice@exa_mple.com');
    }

    public function testRejectsResourceWithoutExtractableHost(): void
    {
        $this->expectException(InvalidResource::class);

        (new ResourceHostExtractor())->extract('not-a-uri-or-account');
    }
}
