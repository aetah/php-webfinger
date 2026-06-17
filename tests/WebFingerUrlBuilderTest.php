<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Exception\InvalidResource;
use Aetah\WebFinger\WebFinger;
use PHPUnit\Framework\TestCase;

final class WebFingerUrlBuilderTest extends TestCase
{
    public function testBuildsUrlForAcctResource(): void
    {
        $webFinger = new WebFinger();
        $url = $webFinger->buildQueryUrl('acct:alice@example.com');

        self::assertSame(
            // phpcs:ignore Generic.Files.LineLength.TooLong
            'https://example.com/.well-known/webfinger?resource=acct%3Aalice%40example.com&rel=http%3A%2F%2Fopenid.net%2Fspecs%2Fconnect%2F1.0%2Fissuer',
            $url
        );
    }

    public function testBuildsUrlForHttpsResource(): void
    {
        $webFinger = new WebFinger();
        $url = $webFinger->buildQueryUrl('https://issuer.example/tenant/alice', ['self']);

        self::assertSame(
            // phpcs:ignore Generic.Files.LineLength.TooLong
            'https://issuer.example/.well-known/webfinger?resource=https%3A%2F%2Fissuer.example%2Ftenant%2Falice&rel%5B0%5D=self',
            $url
        );
    }

    public function testRejectsInvalidResource(): void
    {
        $this->expectException(InvalidResource::class);
        (new WebFinger())->buildQueryUrl('acct:missing-host@');
    }
}
