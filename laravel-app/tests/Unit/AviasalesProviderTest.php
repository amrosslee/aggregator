<?php

use App\Domain\Flights\DTO\SearchCriteria;
use App\Domain\Flights\Exceptions\ProviderException;
use App\Infrastructure\Providers\AviasalesProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;

it('maps cheap price offers and airline names into normalized DTOs', function () {
    $http = new HttpFactory;
    $http->fake([
        'https://api.travelpayouts.com/v1/prices/cheap*' => $http->response([
            'success' => true,
            'currency' => 'usd',
            'data' => [
                'DXB' => [
                    '0' => [
                        'price' => 129.99,
                        'airline' => 'ms',
                        'flight_number' => 912,
                        'departure_at' => '2027-01-15T08:40:00+02:00',
                        'return_at' => null,
                        'expires_at' => '2027-01-01T00:00:00Z',
                    ],
                ],
            ],
        ], 200),
        'https://api.travelpayouts.com/data/en/airlines.json*' => $http->response([
            ['iata' => 'MS', 'name' => 'EgyptAir'],
        ], 200),
    ]);

    $provider = new AviasalesProvider($http, 'test-token');
    $criteria = new SearchCriteria(
        origin: 'CAI',
        destination: 'DXB',
        departureDate: new DateTimeImmutable('2027-01-15'),
        currency: 'USD',
    );

    $offers = $provider->search($criteria);

    expect($offers)->toHaveCount(1);

    $offer = $offers->all()[0];
    expect($offer->provider)->toBe('aviasales')
        ->and($offer->price->amount)->toBe(12999)
        ->and($offer->price->currency)->toBe('USD')
        ->and($offer->durationMinutes())->toBeNull()
        ->and($offer->segments)->toHaveCount(1);

    $segment = $offer->segments[0];
    expect($segment->origin)->toBe('CAI')
        ->and($segment->destination)->toBe('DXB')
        ->and($segment->carrier)->toBe('MS')
        ->and($segment->carrierName)->toBe('EgyptAir')
        ->and($segment->flightNumber)->toBe('MS912')
        ->and($segment->departsAt->format(DATE_ATOM))->toBe('2027-01-15T08:40:00+02:00')
        ->and($segment->arrivesAt)->toBeNull();

    $http->assertSent(function (Request $request): bool {
        return $request->hasHeader('X-Access-Token', 'test-token')
            && str_starts_with($request->url(), 'https://api.travelpayouts.com/v1/prices/cheap')
            && ! str_contains($request->url(), 'test-token')
            && $request['origin'] === 'CAI'
            && $request['destination'] === 'DXB'
            && $request['depart_date'] === '2027-01-15'
            && $request['currency'] === 'usd';
    });
});

it('maps a round-trip return date into the cheap endpoint query', function () {
    $http = new HttpFactory;
    $http->fake([
        'https://api.travelpayouts.com/v1/prices/cheap*' => $http->response([
            'success' => true,
            'currency' => 'eur',
            'data' => [],
        ], 200),
    ]);

    $provider = new AviasalesProvider($http, 'test-token');
    $criteria = new SearchCriteria(
        origin: 'MAD',
        destination: 'BCN',
        departureDate: new DateTimeImmutable('2027-03-10'),
        returnDate: new DateTimeImmutable('2027-03-20'),
        currency: 'EUR',
    );

    expect($provider->search($criteria))->toHaveCount(0);

    $http->assertSent(fn (Request $request): bool => $request['return_date'] === '2027-03-20');
});

it('returns an empty collection without fetching the airline catalog', function () {
    $http = new HttpFactory;
    $http->fake([
        'https://api.travelpayouts.com/v1/prices/cheap*' => $http->response([
            'success' => true,
            'currency' => 'usd',
            'data' => [],
        ], 200),
    ]);

    $provider = new AviasalesProvider($http, 'test-token');
    $criteria = new SearchCriteria('CAI', 'DXB', new DateTimeImmutable('2027-01-15'));

    expect($provider->search($criteria))->toHaveCount(0);

    $http->assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/data/en/airlines.json'));
});

it('throws ProviderException when API token is missing without making HTTP calls', function () {
    $http = new HttpFactory;
    $http->fake();

    $provider = new AviasalesProvider($http, '');
    $criteria = new SearchCriteria('CAI', 'DXB', new DateTimeImmutable('2027-01-15'));

    expect(fn () => $provider->search($criteria))
        ->toThrow(ProviderException::class, 'Aviasales API token is not configured.');

    $http->assertNothingSent();
});

it('throws ProviderException on HTTP errors', function () {
    $http = new HttpFactory;
    $http->fake([
        'https://api.travelpayouts.com/v1/prices/cheap*' => $http->response(['error' => 'unauthorized'], 401),
    ]);

    $provider = new AviasalesProvider($http, 'bad-token');
    $criteria = new SearchCriteria('CAI', 'DXB', new DateTimeImmutable('2027-01-15'));

    expect(fn () => $provider->search($criteria))
        ->toThrow(ProviderException::class, 'Aviasales returned HTTP 401.');
});

it('throws ProviderException when supplier reports success false', function () {
    $http = new HttpFactory;
    $http->fake([
        'https://api.travelpayouts.com/v1/prices/cheap*' => $http->response([
            'success' => false,
            'error' => 'Invalid origin',
        ], 200),
    ]);

    $provider = new AviasalesProvider($http, 'test-token');
    $criteria = new SearchCriteria('CAI', 'DXB', new DateTimeImmutable('2027-01-15'));

    expect(fn () => $provider->search($criteria))
        ->toThrow(ProviderException::class, 'Aviasales returned an invalid response payload.');
});

it('throws ProviderException on connection failure', function () {
    $http = new HttpFactory;
    $http->fake(function (): never {
        throw new ConnectionException('timed out');
    });

    $provider = new AviasalesProvider($http, 'test-token');
    $criteria = new SearchCriteria('CAI', 'DXB', new DateTimeImmutable('2027-01-15'));

    expect(fn () => $provider->search($criteria))
        ->toThrow(ProviderException::class, 'Aviasales request failed.');
});

it('throws ProviderException when an offer is missing required fields', function () {
    $http = new HttpFactory;
    $http->fake([
        'https://api.travelpayouts.com/v1/prices/cheap*' => $http->response([
            'success' => true,
            'currency' => 'usd',
            'data' => [
                'DXB' => [
                    '0' => [
                        'price' => 100,
                        'airline' => 'MS',
                        'flight_number' => 912,
                    ],
                ],
            ],
        ], 200),
        'https://api.travelpayouts.com/data/en/airlines.json*' => $http->response([
            ['iata' => 'MS', 'name' => 'EgyptAir'],
        ], 200),
    ]);

    $provider = new AviasalesProvider($http, 'test-token');
    $criteria = new SearchCriteria('CAI', 'DXB', new DateTimeImmutable('2027-01-15'));

    expect(fn () => $provider->search($criteria))
        ->toThrow(ProviderException::class, 'Aviasales offer is missing required field: departure_at.');
});
