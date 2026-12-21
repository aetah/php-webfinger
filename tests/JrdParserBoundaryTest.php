<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Tests;

use Aetah\Jrd\Exception\JrdException;
use Aetah\WebFinger\Exception\InvalidResourceDescriptor;
use Aetah\WebFinger\Service\JrdParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JrdParserBoundaryTest extends TestCase
{
    public function testNullableOptionalMembersAndLegacyModelTypes(): void
    {
        $descriptor = (new JrdParser())->parse([
            'aliases' => null,
            'properties' => null,
            'links' => [[
                'rel' => 'self',
                'template' => 'https://example.com/{uri}',
                'href' => null,
                'titles' => null,
                'properties' => null,
            ]],
        ]);
        self::assertInstanceOf(\Aetah\WebFinger\Model\ResourceDescriptor::class, $descriptor);
        self::assertSame([], $descriptor->aliases);
        self::assertSame([], $descriptor->properties);
        self::assertCount(1, $descriptor->links);
        $link = $descriptor->links[0];
        self::assertInstanceOf(\Aetah\WebFinger\Model\Link::class, $link);
        self::assertSame('https://example.com/{uri}', $link->template);
        self::assertNull($link->href);
        self::assertSame([], $link->titles);
        self::assertSame([], $link->properties);
        self::assertSame([], (new JrdParser())->parse(['links' => null])->links);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidDescriptors(): iterable
    {
        yield 'non-array aliases' => [['aliases' => 'invalid']];
        yield 'invalid alias' => [['aliases' => [false]]];
        yield 'non-object properties' => [['properties' => 'invalid']];
        yield 'numeric property' => [['properties' => ['value']]];
        yield 'invalid links' => [['links' => 'invalid']];
        yield 'non-object link' => [['links' => ['invalid']]];
        yield 'missing rel' => [['links' => [['href' => 'https://example.org']]]];
        yield 'empty rel' => [['links' => [['rel' => '']]]];
        yield 'invalid titles' => [['links' => [['rel' => 'self', 'titles' => 'invalid']]]];
        yield 'nested titles' => [['links' => [['rel' => 'self', 'titles' => ['en' => ['nested']]]]]];
        yield 'numeric href' => [['links' => [['rel' => 'self', 'href' => 123]]]];
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('invalidDescriptors')]
    public function testInvalidPayloadRetainsExceptionContract(array $payload): void
    {
        try {
            (new JrdParser())->parse($payload);
            self::fail('Invalid descriptor was accepted.');
        } catch (InvalidResourceDescriptor $error) {
            self::assertInstanceOf(JrdException::class, $error->getPrevious());
        }
    }

    public function testInvalidJsonRetainsExceptionContract(): void
    {
        $this->expectException(InvalidResourceDescriptor::class);
        (new JrdParser())->parseJson('{');
    }
}
