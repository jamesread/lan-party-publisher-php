<?php

use LanPartyPublisherPhp\Event;
use LanPartyPublisherPhp\Organisation;
use LanPartyPublisherPhp\Provenance;
use LanPartyPublisherPhp\Publisher;
use LanPartyPublisherPhp\Venue;

function buildAggregate(): Publisher
{
    $publisher = Publisher::makeAggregate()
        ->setPublisher('lanlist.info', 'lanlist.info', 'https://lanlist.info', 'https://lanlist.info/contact');

    $fromFeed = Provenance::make('pixelpitlan.example.org', 'pixel-pit-lan', [
        'originUrl' => 'https://pixelpitlan.example.org/lpps.json',
    ])->via('lanlist.info');

    $publisher->createOrganisation('Pixel Pit LAN', [
        'publisherUniqueId' => 412,
        'provenance' => $fromFeed,
    ]);

    $publisher->addVenues([
        Venue::make('Beeston Community Centre', [
            'publisherUniqueId' => 2210,
            'provenance' => Provenance::make('pixelpitlan.example.org', 'beeston-community-centre')->via('lanlist.info'),
        ]),
    ]);

    $publisher->addEvents('Beeston Community Centre', [
        Event::make('Pixel Pit LAN #43', [
            'publisherUniqueId' => 9051,
            'startDate' => DateTime::createFromFormat('Y-m-d H:i:s', '2026-08-09 10:00:00'),
            'endDate' => DateTime::createFromFormat('Y-m-d H:i:s', '2026-08-10 18:00:00'),
            'provenance' => Provenance::make('pixelpitlan.example.org', 'pp-lan-43')->via('lanlist.info'),
        ]),
    ]);

    $publisher->createOrganisation('Northern Frag Weekend', [
        'publisherUniqueId' => 318,
        'provenance' => Provenance::make('lanlist.info', 318, ['originTermsUrl' => 'https://lanlist.info/contact']),
    ]);

    return $publisher;
}

describe('Aggregator documents', function (): void {
    it('lists organisations with publisher and provenance, and validates against the schema', function (): void {
        $json = buildAggregate()->toJson();
        $document = json_decode($json, true);

        expect(lppsSchemaError($json))->toBeNull()
            ->and($document)->not->toHaveKey('organisation')
            ->and($document['publisher'])->toBe([
                'id' => 'lanlist.info',
                'name' => 'lanlist.info',
                'url' => 'https://lanlist.info',
                'termsUrl' => 'https://lanlist.info/contact',
            ])
            ->and($document['organisations'])->toHaveCount(2)
            ->and($document['organisations'][0]['provenance'])->toBe([
                'originPublisherId' => 'pixelpitlan.example.org',
                'originUniqueId' => 'pixel-pit-lan',
                'originUrl' => 'https://pixelpitlan.example.org/lpps.json',
                'via' => ['lanlist.info'],
            ])
            ->and($document['organisations'][0]['venues'][0]['events'][0]['provenance']['originUniqueId'])->toBe('pp-lan-43')
            ->and($document['organisations'][1]['provenance'])->toBe([
                'originPublisherId' => 'lanlist.info',
                'originUniqueId' => 318,
                'originTermsUrl' => 'https://lanlist.info/contact',
                'via' => [],
            ]);
    });

    it('uses organisations for an aggregate with a single organisation', function (): void {
        $json = Publisher::makeAggregate()->createOrganisation('Only One')->toJson();

        expect(json_decode($json, true))->toHaveKey('organisations')
            ->and(lppsSchemaError($json))->toBeNull();
    });

    it('switches to organisations when a plain publisher gets a second organisation', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('First')
            ->createVenue('First Venue')
            ->addOrganisation(new Organisation('Second'))
            ->createVenue('Second Venue');

        $document = json_decode($publisher->toJson(), true);

        expect($document)->not->toHaveKey('organisation')
            ->and($document['organisations'][0]['venues'][0]['name'])->toBe('First Venue')
            ->and($document['organisations'][1]['venues'][0]['name'])->toBe('Second Venue')
            ->and(lppsSchemaError($publisher->toJson()))->toBeNull();
    });

    it('keeps the single-organisation shape and leaves out publisher when not set', function (): void {
        $document = json_decode(Publisher::make()->createOrganisation('Solo')->toJson(), true);

        expect($document)->toHaveKey('organisation')
            ->and($document)->not->toHaveKey('organisations')
            ->and($document)->not->toHaveKey('publisher');
    });
});

describe('Provenance', function (): void {
    it('appends a re-publisher to via without changing the origin', function (): void {
        $original = Provenance::make('organiser.example', 'lan-1', ['via' => ['peer.example']]);
        $copy = $original->via('lanlist.info');

        expect($copy->via)->toBe(['peer.example', 'lanlist.info'])
            ->and($copy->originPublisherId)->toBe('organiser.example')
            ->and($original->via)->toBe(['peer.example']);
    });

    it('does not add the origin or a repeat to via', function (): void {
        $provenance = Provenance::make('lanlist.info', 7, ['via' => ['peer.example']]);

        expect($provenance->via('lanlist.info')->via)->toBe(['peer.example'])
            ->and($provenance->via('peer.example')->via)->toBe(['peer.example']);
    });

    it('detects a record coming back to its origin or to an aggregator it passed through', function (): void {
        $provenance = Provenance::make('organiser.example', 'lan-1', ['via' => ['lanlist.info']]);

        expect($provenance->isLoopFor('lanlist.info'))->toBeTrue()
            ->and($provenance->isLoopFor('organiser.example'))->toBeTrue()
            ->and($provenance->isLoopFor('lan.party'))->toBeFalse();
    });
});

describe('Schema validation of existing outputs', function (): void {
    it('validates the examples against the v2 schema', function (): void {
        expect(lppsSchemaError((string) buildPixelPitPublisher()->toJson()))->toBeNull()
            ->and(lppsSchemaError(Publisher::make()
                ->createOrganisation('Test Organisation')
                ->createVenue('Test Venue')
                ->createEvent('Test Venue', 'Test Event', sampleEventOptions())
                ->toJson()))->toBeNull();
    });
});

it('reports schema errors, so the validation checks above mean something', function (): void {
    $json = Publisher::make()->createOrganisation('Bad', ['publisherUniqueId' => 'has spaces'])->toJson();

    expect(lppsSchemaError($json))->not->toBeNull();
});
