<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Model;

final class Link
{
    /**
     * @param array<string, string|null> $titles
     * @param array<string, string|null> $properties
     */
    public function __construct(
        public readonly string $rel,
        public readonly ?string $type = null,
        public readonly ?string $href = null,
        public readonly ?string $template = null,
        public readonly array $titles = [],
        public readonly array $properties = []
    ) {
    }
}
