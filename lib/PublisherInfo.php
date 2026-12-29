<?php

declare(strict_types=1);

namespace LanPartyPublisherPhp;

/**
 * Who produced a document: the root "publisher" object (LPPS v2.2).
 */
class PublisherInfo
{
    public function __construct(
        public string $id,
        public ?string $name = null,
        public ?string $url = null,
        public ?string $termsUrl = null,
    ) {
    }
}
