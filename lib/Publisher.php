<?php

namespace LanPartyPublisherPhp;

use Composer\InstalledVersions;
use Exception;

class Publisher
{
    public const SCHEMA_URL = 'https://raw.githubusercontent.com/jamesread/lan-party-publishing-standard/main/lan-party-publishing-standard-v2.schema';

    private ?Organisation $organizer = null;

    /** @var array<int, Organisation> */
    private array $organisations = [];

    private ?PublisherInfo $publisher = null;

    private bool $aggregate = false;

    public static function make(): self
    {
        return new self();
    }

    /**
     * A publisher for an aggregator: the document lists its organisations in "organisations",
     * however many there are.
     */
    public static function makeAggregate(): self
    {
        $publisher = new self();
        $publisher->aggregate = true;

        return $publisher;
    }

    /**
     * Says who produced the document: the root "publisher" object. $id is the publisher's
     * domain name, such as lanlist.info.
     */
    public function setPublisher(string $id, ?string $name = null, ?string $url = null, ?string $termsUrl = null): self
    {
        $this->publisher = new PublisherInfo($id, $name, $url, $termsUrl);

        return $this;
    }

    public function getPublisher(): ?PublisherInfo
    {
        return $this->publisher;
    }

    /**
     * Adds an organisation and makes it the current one, which createVenue(), addVenues(),
     * createEvent() and addEvents() work on.
     *
     * @param array<string, mixed> $opts
     */
    public function createOrganisation(string $name, array $opts = []): self
    {
        $organisation = new Organisation($name);

        if (!empty($opts)) {
            ModelBase::applyOptions($organisation, $opts);
        }

        return $this->addOrganisation($organisation);
    }

    /**
     * Adds an organisation and makes it the current one.
     */
    public function addOrganisation(Organisation $organisation): self
    {
        $this->organisations[] = $organisation;
        $this->organizer = $organisation;

        return $this;
    }

    /**
     * @return array<int, Organisation>
     */
    public function getOrganisations(): array
    {
        return $this->organisations;
    }

    /**
     * @param array<string, mixed> $opts
     */
    public function createVenue(string $name, array $opts = []): self
    {
        $this->organizer->createVenue($name, $opts);

        return $this;
    }

    /**
     * @param array<int, Venue> $venues
     */
    public function addVenues(array $venues): self
    {
        foreach ($venues as $venue) {
            $this->organizer->addVenue($venue);
        }

        return $this;
    }

    /**
     * @param array<string, mixed> $opts
     */
    public function createEvent(int|string $venue, string $name, array $opts = []): self
    {
        $venue = $this->organizer->getVenue($venue);

        if (is_null($venue)) {
            throw new Exception('Venue not found');
        }

        $venue->createEvent($name, $opts);

        return $this;
    }

    /**
     * @param array<int, Event> $events
     */
    public function addEvents(int|string $venue, array $events): self
    {
        $venue = $this->organizer->getVenue($venue);

        if (is_null($venue)) {
            throw new Exception('Venue not found');
        }

        foreach ($events as $event) {
            $venue->addEvent($event);
        }

        return $this;
    }

    public function getOrganisation(): Organisation
    {
        return $this->organizer;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $generator = 'lan-party-publisher-php ' . InstalledVersions::getVersion('jamesread/lan-party-publisher-php');

        $document = [
            '$schema' => self::SCHEMA_URL,
            'generator' => $generator,
        ];

        if ($this->publisher instanceof PublisherInfo) {
            $document['publisher'] = $this->publisher;
        }

        if ($this->aggregate || count($this->organisations) > 1) {
            $document['organisations'] = $this->organisations;
        } else {
            $document['organisation'] = $this->organizer;
        }

        return $document;
    }

    public function toJson(): string
    {
        $data = json_decode(json_encode($this->toArray()), true);

        return json_encode(self::omitNulls($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function omitNulls(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            $result[$key] = is_array($value) ? self::omitNulls($value) : $value;
        }

        return $result;
    }
}
