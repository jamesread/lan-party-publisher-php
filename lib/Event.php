<?php

namespace LanPartyPublisherPhp;

use DateTime;

class Event extends ModelBase
{
    public ?string $url = null;

    public ?string $eventStatus = null;

    public ?int $eventAttendanceMode = null;

    public ?string $startDate = null;

    public ?string $endDate = null;

    public ?string $previousStartDate = null;

    public ?int $maximumAttendeeCapacity = null;

    public ?int $remainingAttendeeCapacity = null;

    /** @var array<int, Ticket> */
    public array $tickets = [];

    public ?int $sleeping = null;

    public ?bool $hasShowers = null;

    public ?int $alcoholPolicy = null;

    public ?int $smokingPolicy = null;

    public ?int $agePolicy = null;

    public ?int $foodPolicy = null;

    public ?int $networkConnectionMbps = null;

    public ?int $internetConnectionMbps = null;

    public ?int $wifiConnectionMbps = null;

    public ?string $description = null;

    public function __construct(
        string|null $name = null,
        string $apiType = '?',
        int $apiVersion = 2,
        string|int $publisherUniqueId = '',
    ) {
        parent::__construct(
            $name,
            $apiType,
            $apiVersion,
            $publisherUniqueId,
        );
    }

    /**
     * @param array<string, mixed> $opts
     */
    public static function make(?string $name = null, array $opts = []): self
    {
        $event = new self($name);

        if (!empty($opts)) {
            self::applyOptions($event, $opts);
        }

        return $event;
    }

    public function setStartDate(DateTime $startDate): void
    {
        $this->startDate = self::formatDateTime($startDate);
    }

    public function setEndDate(DateTime $endDate): void
    {
        $this->endDate = self::formatDateTime($endDate);
    }

    public function addTicket(Ticket $ticket): void
    {
        $this->tickets[] = $ticket;
    }
}
