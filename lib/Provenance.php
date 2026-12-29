<?php

declare(strict_types=1);

namespace LanPartyPublisherPhp;

/**
 * Where a record first came from, and the aggregators it has passed through (LPPS v2.2).
 */
class Provenance
{
    /**
     * @param array<int, string> $via publisher ids of the aggregators the record passed through, oldest first
     */
    public function __construct(
        public string $originPublisherId,
        public string|int $originUniqueId,
        public ?string $originUrl = null,
        public ?string $originTermsUrl = null,
        public array $via = [],
    ) {
    }

    /**
     * @param array<string, mixed> $opts originUrl, originTermsUrl, via
     */
    public static function make(string $originPublisherId, string|int $originUniqueId, array $opts = []): self
    {
        $via = $opts['via'] ?? [];

        return new self(
            originPublisherId: $originPublisherId,
            originUniqueId: $originUniqueId,
            originUrl: $opts['originUrl'] ?? null,
            originTermsUrl: $opts['originTermsUrl'] ?? null,
            via: is_array($via) ? array_values($via) : [],
        );
    }

    /**
     * A copy of this provenance for re-publishing by $publisherId: the origin is kept and
     * $publisherId is appended to via, unless it is the origin or already listed.
     */
    public function via(string $publisherId): self
    {
        $copy = clone $this;

        if ($publisherId !== $this->originPublisherId && ! in_array($publisherId, $this->via, true)) {
            $copy->via[] = $publisherId;
        }

        return $copy;
    }

    /**
     * Whether a record with this provenance is $publisherId's own record coming back, and should
     * not be imported by it.
     */
    public function isLoopFor(string $publisherId): bool
    {
        return $this->originPublisherId === $publisherId || in_array($publisherId, $this->via, true);
    }
}
