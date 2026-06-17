<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Util;

use Aetah\WebFinger\Exception\InvalidResourceDescriptor;

final class Json
{
    /**
     * @return array<string, mixed>
     */
    public static function decodeObject(string $json): array
    {
        try {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidResourceDescriptor('Invalid JSON payload.', previous: $e);
        }

        if (!is_array($decoded)) {
            throw new InvalidResourceDescriptor('Expected JSON object.');
        }

        $parsed = [];
        foreach ($decoded as $key => $value) {
            if (!is_string($key)) {
                throw new InvalidResourceDescriptor('Expected JSON object with string keys.');
            }
            $parsed[$key] = $value;
        }

        return $parsed;
    }
}
