<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Service;

use Aetah\WebFinger\WebFinger;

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
        $query = ['resource' => trim($resource)];

        $rels = array_values(array_filter($rels, static fn (string $rel): bool => $rel !== ''));
        if ($rels === []) {
            $query['rel'] = WebFinger::DEFAULT_REL;
        } else {
            $query['rel'] = $rels;
        }

        return sprintf(
            'https://%s/.well-known/webfinger?%s',
            $host,
            http_build_query($query, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986)
        );
    }
}
