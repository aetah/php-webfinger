<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Service;

final class UrlBuilder
{
    public function __construct(
        private readonly ResourceHostExtractor $resourceHostExtractor
    ) {
    }

    /**
     * @param list<string> $rels
     */
    public function build(string $resource, array $rels = []): string
    {
        $host = $this->resourceHostExtractor->extract($resource);
        $query = 'resource=' . rawurlencode(trim($resource));
        // RFC 7033 section 4.3 uses repeated keys, not PHP array notation.
        foreach ($rels as $rel) {
            if ($rel !== '') {
                $query .= '&rel=' . rawurlencode($rel);
            }
        }

        return sprintf('https://%s/.well-known/webfinger?%s', $host, $query);
    }
}
