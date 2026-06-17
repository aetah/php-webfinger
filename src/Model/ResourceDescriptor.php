<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Model;

final class ResourceDescriptor
{
    /**
     * @param list<string> $aliases
     * @param array<string, string|null> $properties
     * @param list<Link> $links
     */
    public function __construct(
        public readonly string $subject,
        public readonly array $aliases = [],
        public readonly array $properties = [],
        public readonly array $links = []
    ) {
    }

    public function findFirstLinkByRel(string $rel): ?Link
    {
        foreach ($this->links as $link) {
            if ($link->rel === $rel) {
                return $link;
            }
        }

        return null;
    }
}
