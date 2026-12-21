<?php

declare(strict_types=1);

namespace Aetah\WebFinger;

use Aetah\Jrd\Model\ResourceDescriptor;
use Aetah\WebFinger\Contract\HttpClientInterface;
use Aetah\WebFinger\Exception\WebFingerException;
use Aetah\WebFinger\Service\JrdParser;
use Aetah\WebFinger\Service\ResourceHostExtractor;
use Aetah\WebFinger\Service\UrlBuilder;

final class WebFinger
{
    public const ISSUER_REL = 'http://openid.net/specs/connect/1.0/issuer';

    /** @deprecated Pass ISSUER_REL explicitly for OpenID Connect discovery. */
    public const DEFAULT_REL = self::ISSUER_REL;

    private readonly UrlBuilder $urlBuilder;
    private readonly JrdParser $jrdParser;

    public function __construct(
        ?ResourceHostExtractor $resourceHostExtractor = null,
        ?JrdParser $jrdParser = null
    ) {
        $this->urlBuilder = new UrlBuilder($resourceHostExtractor ?? new ResourceHostExtractor());
        $this->jrdParser = $jrdParser ?? new JrdParser();
    }

    /**
     * @param list<string> $rels
     */
    public function buildQueryUrl(string $resource, array $rels = []): string
    {
        return $this->urlBuilder->build($resource, $rels);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function parseResourceDescriptor(array $payload): ResourceDescriptor
    {
        return $this->jrdParser->parse($payload);
    }

    /**
     * @param list<string> $rels
     *
     * @throws WebFingerException
     */
    public function query(string $resource, HttpClientInterface $httpClient, array $rels = []): ResourceDescriptor
    {
        $url = $this->buildQueryUrl($resource, $rels);
        $response = $httpClient->get($url, ['Accept' => 'application/jrd+json, application/json']);

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new WebFingerException(
                sprintf('WebFinger request failed with HTTP status %d.', $response->statusCode)
            );
        }

        return $this->jrdParser->parseJson($response->body);
    }
}
