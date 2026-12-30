<div align="center">
  <h1>lan-party-publisher-php</h1>

  A PHP library for the <a href="https://github.com/jamesread/lan-party-publishing-standard">LAN Party Publishing Standard</a>, making it easy to publish machine-readable LAN event data.

[![Maturity Badge](https://img.shields.io/badge/maturity-Production-brightgreen)](#none)
[![Discord](https://img.shields.io/discord/846737624960860180?label=Discord%20Server)](https://discord.gg/jhYWWpNJ3v)

</div>

## Standard version compatibility

Library major versions align with the standard major version:

| Library version | Standard version | PHP |
|-----------------|------------------|-----|
| v1.x            | [v1](https://github.com/jamesread/lan-party-publishing-standard/blob/main/lan-party-publishing-standard-v1.schema) | ^8.1 |
| v2.x            | [v2](https://github.com/jamesread/lan-party-publishing-standard/blob/main/lan-party-publishing-standard-v2.schema) | ^8.3 |

Use v1.x of this library when publishing against standard v1. Use v2.x when publishing against standard v2. See the [standard repository](https://github.com/jamesread/lan-party-publishing-standard) for the specification, JSON schemas, and migration notes. See [CHANGELOG.md](CHANGELOG.md) for library release notes.

Every document names the library version and the exact standard version it was written for in the root `generator` field, for example `lan-party-publisher-php 2.4.0 (LPPS 2.2.0)`. In code, they are `Publisher::libraryVersion()` and `Publisher::SPEC_VERSION`.

## Using the PHP Library

```shell
composer require jamesread/lan-party-publisher-php:^2
```

Look at the [examples](examples) to help get you started. After `composer install`, run an example with:

```shell
php examples/basic.php
```

For a full real-world document matching the standard's reference output, see [examples/pixelPit.php](examples/pixelPit.php) (based on [pixel-pit.json](https://github.com/jamesread/lan-party-publishing-standard/blob/main/example-outputs/pixel-pit.json)).

## Aggregators and provenance

Listing sites that re-publish other organisers' events (standard v2.2) can name themselves as the publisher, list many organisations, and record where each record came from:

```php
use LanPartyPublisherPhp\Provenance;
use LanPartyPublisherPhp\Publisher;

$publisher = Publisher::makeAggregate()
    ->setPublisher('lanlist.info', 'lanlist.info', 'https://lanlist.info', 'https://lanlist.info/contact');

// A record from an organiser's own feed: keep its origin and add yourself to `via`.
$publisher->createOrganisation('Pixel Pit LAN', [
    'publisherUniqueId' => 412,
    'provenance' => Provenance::make('pixelpitlan.example.org', 'pixel-pit-lan')->via('lanlist.info'),
]);

echo $publisher->toJson(); // { "publisher": {...}, "organisations": [...] }
```

When importing, skip any record for which `$provenance->isLoopFor('your.domain')` is true: it is one of your own records coming back. The tests validate output against a copy of the standard's schema in `tests/fixtures/`.
