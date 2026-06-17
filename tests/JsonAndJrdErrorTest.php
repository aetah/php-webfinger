<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Exception\InvalidResourceDescriptor;
use Aetah\WebFinger\Service\JrdParser;
use Aetah\WebFinger\Util\Json;
use PHPUnit\Framework\TestCase;

final class JsonAndJrdErrorTest extends TestCase
{
    public function testJsonDecodeRejectsInvalidJson(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        Json::decodeObject('{');
    }

    public function testJsonDecodeRejectsNonObjectPayload(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        Json::decodeObject('"hello"');
    }

    public function testJsonDecodeRejectsObjectWithIntegerKeyAfterDecoding(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        Json::decodeObject('{"0":"value"}');
    }

    public function testParseJsonBuildsDescriptorFromValidPayload(): void
    {
        $descriptor = (new JrdParser())->parseJson(
            '{"subject":"acct:alice@example.com","links":[{"rel":"self","href":"https://example.com/@alice"}]}'
        );

        self::assertSame('acct:alice@example.com', $descriptor->subject);
        self::assertSame('self', $descriptor->links[0]->rel);
    }

    public function testRejectsNonArrayAliases(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'aliases' => 'https://example.com/@alice',
        ]);
    }

    public function testRejectsInvalidPropertyValueType(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'properties' => [
                'http://example.com/property' => ['not-allowed'],
            ],
        ]);
    }

    public function testRejectsInvalidLinkTitlesShape(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        (new JrdParser())->parse([
            'subject' => 'acct:alice@example.com',
            'links' => [[
                'rel' => 'self',
                'href' => 'https://example.com/@alice',
                'titles' => ['en' => ['nested']],
            ]],
        ]);
    }
}
