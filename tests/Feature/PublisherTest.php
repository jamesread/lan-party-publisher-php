<?php

use LanPartyPublisherPhp\Publisher;
use LanPartyPublisherPhp\Venue;

describe('JSON Output', function (): void {
    it('correctly outputs the `Organisation`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation(),
        ]);
    });

    it('correctly outputs the `Organisation` with additional data', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation', [
                'websiteUrl' => 'https://example.com',
                'steamGroupUrl' => 'https://steamcommunity.com/groups/example',
                'image' => 'https://example.com/banner.png',
                'description' => 'Test Description',
            ]);

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation([
                'websiteUrl' => 'https://example.com',
                'steamGroupUrl' => 'https://steamcommunity.com/groups/example',
                'image' => 'https://example.com/banner.png',
                'description' => 'Test Description',
            ]),
        ]);
    });

    it('correctly outputs the `Organisation` and `Venue`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $venue = $publisher->getOrganisation()->createVenue('Test Venue');

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation([
                'venues' => [jsonSnapshot($venue)],
            ]),
        ]);
    });

    it('correctly outputs with the `Organisation`, `Venue` and `Event`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $venue = $publisher->getOrganisation()->createVenue('Test Venue');
        $event = $venue->createEvent('Test Event');

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation([
                'venues' => [
                    [...jsonSnapshot($venue), 'events' => [jsonSnapshot($event)]],
                ],
            ]),
        ]);
    });

    it('correctly outputs `multiple venues`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $organisation = $publisher->getOrganisation();
        $venues = [];

        for ($i = 0; $i < 3; $i++) {
            $venue = new Venue('Test Venue ' . $i);
            $venue->createEvent('Test Event ' . $i);
            $venues[] = $venue;
            $organisation->addVenue($venue);
        }

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation([
                'venues' => array_map(
                    fn (object|array $venue): array => [...jsonSnapshot($venue), 'events' => array_map(jsonSnapshot(...), $venue->events)],
                    $venues
                ),
            ]),
        ]);
    });

    it('correctly outputs `multiple events`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $venue = $publisher->getOrganisation()->createVenue('Test Venue');
        $events = [];

        for ($i = 0; $i < 3; $i++) {
            $events[] = $venue->createEvent('Test Event ' . $i);
        }

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation([
                'venues' => [
                    [...jsonSnapshot($venue), 'events' => array_map(jsonSnapshot(...), $events)],
                ],
            ]),
        ]);
    });

    it('correctly outputs a `venue` with custom properties', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Test Venue', [
                'gpsLatitude' => 51.5072,
                'gpsLongitude' => 0.1276,
                'countryCode' => 'GB',
            ]);

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation([
                'venues' => [
                    expectedVenue([
                        'gpsLatitude' => 51.5072,
                        'gpsLongitude' => 0.1276,
                        'countryCode' => 'GB',
                    ]),
                ],
            ]),
        ]);
    });

    it('correctly outputs a `event` with custom properties', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Test Venue')
            ->createEvent('Test Venue', 'Test Event', sampleEventOptions());

        expectJsonDocument(json_decode($publisher->toJson(), true), [
            ...createSchemaStructure(),
            'organisation' => expectedOrganisation([
                'venues' => [
                    expectedVenue([
                        'events' => [expectedSampleEvent()],
                    ]),
                ],
            ]),
        ]);
    });
});

describe('Array Output', function (): void {
    it('correctly outputs the `Organisation`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });

    it('correctly outputs the `Organisation` with additional data', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation', [
                'websiteUrl' => 'https://example.com',
                'steamGroupUrl' => 'https://steamcommunity.com/groups/example',
                'image' => 'https://example.com/banner.png',
                'description' => 'Test Description',
            ]);

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });

    it('correctly outputs the `Organisation` and `Venue`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $publisher->getOrganisation()->createVenue('Test Venue');

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });

    it('correctly outputs with the `Organisation`, `Venue` and `Event`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $publisher->getOrganisation()->createVenue('Test Venue')->createEvent('Test Event');

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });

    it('correctly outputs `multiple venues`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $organisation = $publisher->getOrganisation();

        for ($i = 0; $i < 3; $i++) {
            $venue = new Venue('Test Venue ' . $i);
            $venue->createEvent('Test Event ' . $i);
            $organisation->addVenue($venue);
        }

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });

    it('correctly outputs `multiple events`', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation');

        $venue = $publisher->getOrganisation()->createVenue('Test Venue');

        for ($i = 0; $i < 3; $i++) {
            $venue->createEvent('Test Event ' . $i);
        }

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });

    it('correctly outputs a `venue` with custom properties', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Test Venue', [
                'gpsLatitude' => 51.5072,
                'gpsLongitude' => 0.1276,
            ]);

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });

    it('correctly outputs a `event` with custom properties', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Test Venue')
            ->createEvent('Test Venue', 'Test Event', sampleEventOptions());

        expect($publisher->toArray())->toBe([
            ...createSchemaStructure(),
            'organisation' => $publisher->getOrganisation(),
        ]);
    });
});

describe('Venue lookup', function (): void {
    it('throws when an event is added to a venue name that does not exist', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Test Venue');

        expect(fn (): Publisher => $publisher->createEvent('Missing Venue', 'Test Event'))
            ->toThrow(Exception::class, 'Venue not found');

        expect($publisher->getOrganisation()->venues[0]->events)->toBe([]);
    });

    it('finds a venue by name when it is not the first', function (): void {
        $publisher = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Venue A')
            ->createVenue('Venue B')
            ->createEvent('Venue B', 'Test Event');

        $venues = $publisher->getOrganisation()->venues;

        expect($venues[0]->events)->toBe([])
            ->and($venues[1]->events)->toHaveCount(1);
    });
});

describe('Unknown values', function (): void {
    it('omits event properties that were not set, rather than claiming false or 0', function (): void {
        $json = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Test Venue')
            ->createEvent('Test Venue', 'Test Event')
            ->toJson();

        $event = json_decode($json, true)['organisation']['venues'][0]['events'][0];

        foreach ([
            'eventAttendanceMode', 'sleeping', 'hasShowers', 'alcoholPolicy', 'smokingPolicy',
            'agePolicy', 'foodPolicy', 'networkConnectionMbps', 'internetConnectionMbps', 'wifiConnectionMbps',
        ] as $property) {
            expect($event)->not->toHaveKey($property);
        }
    });

    it('keeps stated false and 0 values', function (): void {
        $json = Publisher::make()
            ->createOrganisation('Test Organisation')
            ->createVenue('Test Venue')
            ->createEvent('Test Venue', 'Test Event', ['hasShowers' => false, 'sleeping' => 0])
            ->toJson();

        $event = json_decode($json, true)['organisation']['venues'][0]['events'][0];

        expect($event['hasShowers'])->toBeFalse()
            ->and($event['sleeping'])->toBe(0);
    });
});

describe('Publisher unique IDs', function (): void {
    it('generates IDs that meet the standard format', function (string $name): void {
        $id = Venue::publisherUniqueIdFromName($name);

        expect($id)->toMatch('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/');
    })->with([
        'simple' => 'Test Venue',
        'punctuation' => 'Pixel Pit LAN #42!',
        'long' => str_repeat('Very Long Venue Name ', 10),
        'long with separator at the cut' => str_repeat('a', 63) . ' b',
        'no usable characters' => '###',
    ]);
});
