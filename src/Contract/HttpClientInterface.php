<?php

declare(strict_types=1);

namespace Aetah\WebFinger\Contract;

use Aetah\WebFinger\Model\HttpResponse;

interface HttpClientInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function get(string $url, array $headers = []): HttpResponse;
}
