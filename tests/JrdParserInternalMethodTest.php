<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\WebFinger\Exception\InvalidResourceDescriptor;
use Aetah\WebFinger\Model\Link;
use Aetah\WebFinger\Service\JrdParser;
use PHPUnit\Framework\TestCase;

final class JrdParserInternalMethodTest extends TestCase
{
    public function testParseAliasesReturnsEmptyListForNull(): void
    {
        $result = $this->invokeJrdParserMethod('parseAliases', [null]);

        self::assertSame([], $result);
    }

    public function testParseAliasesRejectsNonArrayValue(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseAliases', ['not-an-array']);
    }

    public function testParsePropertiesReturnsEmptyMapForNull(): void
    {
        $result = $this->invokeJrdParserMethod('parseProperties', [null]);

        self::assertSame([], $result);
    }

    public function testParsePropertiesRejectsNonArrayValue(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseProperties', ['not-an-array']);
    }

    public function testParsePropertiesRejectsNonStringPropertyName(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseProperties', [[0 => 'value']]);
    }

    public function testParseLinksReturnsEmptyListForNull(): void
    {
        $result = $this->invokeJrdParserMethod('parseLinks', [null]);

        self::assertSame([], $result);
    }

    public function testParseLinksRejectsNonArrayValue(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseLinks', ['not-an-array']);
    }

    public function testParseLinksRejectsNonObjectEntry(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseLinks', [['not-an-object']]);
    }

    public function testParseLinksRejectsMissingRel(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseLinks', [[
            'href' => 'https://example.com/@alice',
        ]]);
    }

    public function testParseLinksRejectsEmptyRel(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseLinks', [[
            'rel' => '',
            'href' => 'https://example.com/@alice',
        ]]);
    }

    public function testParseLinksParsesTemplateOnlyLink(): void
    {
        $links = $this->invokeJrdParserMethod('parseLinks', [[[
            'rel' => 'self',
            'template' => 'https://example.com/{uri}',
            'titles' => null,
            'properties' => null,
        ]]]);

        self::assertIsArray($links);
        self::assertCount(1, $links);
        self::assertInstanceOf(Link::class, $links[0]);
        self::assertSame('https://example.com/{uri}', $links[0]->template);
    }

    public function testParseObjectMapReturnsEmptyMapForNull(): void
    {
        $result = $this->invokeJrdParserMethod('parseObjectMap', [null, 'titles']);

        self::assertSame([], $result);
    }

    public function testParseObjectMapRejectsNonArrayValue(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseObjectMap', ['not-an-array', 'titles']);
    }

    public function testParseObjectMapRejectsNonStringValue(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('parseObjectMap', [[
            'en' => ['nested'],
        ], 'titles']);
    }

    public function testNullableStringReturnsNullForNullInput(): void
    {
        $result = $this->invokeJrdParserMethod('nullableString', [null, 'link href']);

        self::assertNull($result);
    }

    public function testNullableStringRejectsNonStringValue(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);

        $this->invokeJrdParserMethod('nullableString', [123, 'link href']);
    }

    /**
     * @param list<mixed> $arguments
     */
    private function invokeJrdParserMethod(string $method, array $arguments): mixed
    {
        $parser = new JrdParser();
        $reflection = new \ReflectionObject($parser);
        $methodReflection = $reflection->getMethod($method);

        return $methodReflection->invokeArgs($parser, $arguments);
    }
}
