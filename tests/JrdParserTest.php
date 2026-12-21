<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Exception\InvalidResourceDescriptor;
use Aetah\WebFinger\Service\JrdParser;
use PHPUnit\Framework\TestCase;

final class JrdParserTest extends TestCase
{
    public function testParsesValidDescriptor(): void
    {
        $descriptor = (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'aliases' => ['https://example.com/@alice'],
            'properties' => [
                'http://schemas.openid.net/specs/connect/1.0/issuer' => 'https://issuer.example',
            ],
            'links' => [[
                'rel' => 'http://openid.net/specs/connect/1.0/issuer',
                'href' => 'https://issuer.example',
                'type' => 'application/json',
                'titles' => ['en' => 'Issuer'],
            ]],
        ]);

        self::assertSame('acct:alice@example.com', $descriptor->subject);
        self::assertCount(1, $descriptor->links);
        self::assertSame('https://issuer.example', $descriptor->links[0]->href);
    }

    public function testParsesMissingSubjectAndRelationOnlyLink(): void
    {
        $descriptor = (new JrdParser())->parseJson('{"links":[{"rel":"self"}],"extension":true}');
        self::assertNull($descriptor->subject);
        self::assertSame('self', $descriptor->links[0]->rel);
        self::assertNull($descriptor->links[0]->href);
        self::assertNull($descriptor->links[0]->template);
    }

    public function testRejectsEmptySubject(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);
        (new JrdParser())->parse(['subject' => '']);
    }

    public function testRejectsNullSubject(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);
        (new JrdParser())->parse(['subject' => null]);
    }

    public function testRejectsPropertiesWhenPresentAsNonObject(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'properties' => 'not-an-object',
        ]);
    }

    public function testRejectsLinkWithEmptyRel(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'links' => [[
                'rel' => '',
                'href' => 'https://example.com/@alice',
            ]],
        ]);
    }
}
