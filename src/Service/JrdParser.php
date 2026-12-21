<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Service;

use Aetah\Jrd\Exception\JrdException;
use Aetah\Jrd\Model\ResourceDescriptor;
use Aetah\Jrd\Service\JrdParser as DescriptorParser;
use Aetah\WebFinger\Exception\InvalidResourceDescriptor;

/**
 * Retains WebFinger's public parser and exception type.
 */
final class JrdParser
{
    public function __construct(private readonly DescriptorParser $parser = new DescriptorParser())
    {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function parse(array $payload): ResourceDescriptor
    {
        try {
            return $this->parser->parse($payload);
        } catch (JrdException $exception) {
            throw new InvalidResourceDescriptor($exception->getMessage(), previous: $exception);
        }
    }

    public function parseJson(string $json): ResourceDescriptor
    {
        try {
            return $this->parser->parseJson($json);
        } catch (JrdException $exception) {
            throw new InvalidResourceDescriptor($exception->getMessage(), previous: $exception);
        }
    }
}
