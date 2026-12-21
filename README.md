# Read-Only Split Notice

This repository is a read-only split of [`aetah/php-openid-toolkit`](https://github.com/aetah/php-openid-toolkit).

- Development happens in the monorepo.
- Feature PRs and issues should be opened against `aetah/php-openid-toolkit`.
- This split repository is published from the monorepo and should not be treated as the source of truth.

# WebFinger

Production-focused PHP library for WebFinger (RFC 7033) request URL generation,
HTTP query orchestration, and JRD parsing.

## Features

- RFC 7033 compatible `/.well-known/webfinger` URL generation.
- Host extraction for `acct:` resources and URI-based resources.
- Typed JRD parsing through the shared aetah/jrd library.
- HTTP transport abstraction for host application integration.
- Typed models for robust third-party use.

## Install

```bash
composer require aetah/webfinger
```

## Quick Start

```php
<?php

declare(strict_types=1);

use Aetah\WebFinger\Http\StreamHttpClient;
use Aetah\WebFinger\WebFinger;

$webFinger = new WebFinger();
$client = new StreamHttpClient();
$url = $webFinger->buildQueryUrl('acct:alice@example.com');
$descriptor = $webFinger->query('acct:alice@example.com', $client);
```

## Upgrading from issuer-only discovery

Queries now return all available relations unless you request a filter.
To keep the previous OpenID Connect behavior, pass
`[WebFinger::ISSUER_REL]` as the third argument to `query()` or the
second argument to `buildQueryUrl()`. Multiple filters use repeated
`rel` parameters as specified in RFC 7033 section 4.3.

The old Link and ResourceDescriptor class names remain aliases for the
shared JRD models. Handle missing subjects and links without a target
before using these values. The runtime requires PHP 8.1 or later and
the development tools require PHP 8.3 or later.

## RFC

WebFinger:
https://datatracker.ietf.org/doc/html/rfc7033

JRD:
https://datatracker.ietf.org/doc/html/rfc7033#section-4.4

## Security Notes

This package intentionally does not enforce HTTP client policies such as:

- TLS pinning and certificate policies.
- Retry strategy and backoff.
- Timeouts and request budgets.
- Caching behavior.

These controls belong to the host application transport implementation.

## Quality Checks

### Run Static Analysis

```bash
composer analyse
```

### Run Tests

```bash
composer test
```

Generated artifacts are written under `build/`:

- `build/phpunit/` for JUnit reports
- `build/coverage/` for coverage output


### Clean Build Artifacts

```bash
composer clean
```

### Run Test Coverage

```bash
composer test:coverage
```

### Run Style Checks

```bash
composer lint
```

### Fix Style Checks

```bash
composer lint:fix
```
## License

Licensed under `AGPL-3.0-or-later`. See `LICENSE` for details.
