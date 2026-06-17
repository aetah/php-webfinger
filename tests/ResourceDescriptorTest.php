<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Model\Link;
use Aetah\WebFinger\Model\ResourceDescriptor;
use PHPUnit\Framework\TestCase;

final class ResourceDescriptorTest extends TestCase
{
    public function testFindFirstLinkByRelReturnsMatchingLink(): void
    {
        $descriptor = new ResourceDescriptor(
            subject: 'acct:alice@example.com',
            links: [
                new Link(rel: 'self', href: 'https://example.com/@alice'),
                new Link(rel: 'http://openid.net/specs/connect/1.0/issuer', href: 'https://issuer.example'),
            ]
        );

        $link = $descriptor->findFirstLinkByRel('http://openid.net/specs/connect/1.0/issuer');

        self::assertNotNull($link);
        self::assertSame('https://issuer.example', $link->href);
    }

    public function testFindFirstLinkByRelReturnsNullWhenNoMatchExists(): void
    {
        $descriptor = new ResourceDescriptor(
            subject: 'acct:alice@example.com',
            links: [
                new Link(rel: 'self', href: 'https://example.com/@alice'),
            ]
        );

        self::assertNull($descriptor->findFirstLinkByRel('missing'));
    }
}
