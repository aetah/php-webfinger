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
            'https://example.com/.well-known/webfinger?resource=acct%3Aalice%40example.com',
            $url
        );
    }

    public function testBuildsUrlForHttpsResource(): void
    {
        $webFinger = new WebFinger();
        $url = $webFinger->buildQueryUrl('https://issuer.example/tenant/alice', ['self']);

        self::assertSame(
            'https://issuer.example/.well-known/webfinger?resource='
            . 'https%3A%2F%2Fissuer.example%2Ftenant%2Falice&rel=self',
            $url
        );
    }

    public function testUsesRepeatedEncodedRelationParametersInOrder(): void
    {
        $url = (new WebFinger())->buildQueryUrl('acct:alice@example.org', [
            'self', '', 'https://example.org/rel?a=b&c=d', 'self',
        ]);
        self::assertSame(
            'https://example.org/.well-known/webfinger?resource=acct%3Aalice%40example.org'
            . '&rel=self&rel=https%3A%2F%2Fexample.org%2Frel%3Fa%3Db%26c%3Dd&rel=self',
            $url
        );
    }

    public function testRequestsIssuerExplicitly(): void
    {
        $url = (new WebFinger())->buildQueryUrl('acct:alice@example.org', [WebFinger::ISSUER_REL]);
        self::assertStringEndsWith('&rel=http%3A%2F%2Fopenid.net%2Fspecs%2Fconnect%2F1.0%2Fissuer', $url);
    }

    public function testRejectsInvalidResource(): void
    {
        $this->expectException(InvalidResource::class);
        (new WebFinger())->buildQueryUrl('acct:missing-host@');
    }
}
