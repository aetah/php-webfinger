<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Service;

use Aetah\WebFinger\Exception\InvalidResource;

final class ResourceHostExtractor
{
    public function extract(string $resource): string
    {
        $trimmed = trim($resource);
        if ($trimmed === '') {
            throw new InvalidResource('Resource must not be empty.');
        }

        if (str_starts_with($trimmed, 'acct:')) {
            $account = substr($trimmed, 5);
            $atPosition = strrpos($account, '@');
            if ($atPosition === false || $atPosition === strlen($account) - 1) {
                throw new InvalidResource('Invalid acct URI. Expected acct:user@example.com form.');
            }

            return $this->normalizeHost(substr($account, $atPosition + 1));
        }

        $parsed = parse_url($trimmed);
        if (is_array($parsed) && isset($parsed['host'])) {
            return $this->normalizeHost($parsed['host']);
        }

        if (str_contains($trimmed, '@') && !str_contains($trimmed, '://')) {
            $atPosition = strrpos($trimmed, '@');
            if ($atPosition !== false && $atPosition < strlen($trimmed) - 1) {
                return $this->normalizeHost(substr($trimmed, $atPosition + 1));
            }
        }

        throw new InvalidResource('Unable to extract host from resource.');
    }

    private function normalizeHost(string $host): string
    {
        $host = strtolower(trim($host));
        if ($host === '') {
            throw new InvalidResource('Resource host must not be empty.');
        }
        if (!preg_match('/^[a-z0-9.-]+$/', $host)) {
            throw new InvalidResource('Resource host contains unsupported characters.');
        }

        return $host;
    }
}
