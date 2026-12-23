<?php

use App\Domain\Flights\Contracts\Searchable;
use App\Domain\Flights\DTO\FlightOfferCollection;
use App\Domain\Flights\DTO\SearchCriteria;
use App\Domain\Flights\Exceptions\ProviderException;
use App\Domain\Flights\Services\SearchAggregator;
use App\Infrastructure\Providers\FakeProvider;
use Psr\Log\NullLogger;

function bindSearchAggregator(array $providers): void
{
    app()->instance(
        SearchAggregator::class,
        new SearchAggregator($providers, new NullLogger),
    );
}

it('returns normalized offers from the documented search endpoint', function () {
    bindSearchAggregator([new FakeProvider]);

    $response = $this->getJson('/api/v1/flights/search?'.http_build_query([
        'origin' => 'CAI',
        'destination' => 'DXB',
        'date' => now()->addMonth()->format('Y-m-d'),
        'adults' => 1,
    ]));

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.provider', 'fake')
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'provider',
                    'price' => ['amount', 'currency'],
                    'stops',
                    'duration_minutes',
                    'segments',
                ],
            ],
        ]);
});

it('returns an empty collection when providers return no offers', function () {
    $emptyProvider = new class implements Searchable
    {
        public function search(SearchCriteria $criteria): FlightOfferCollection
        {
            return new FlightOfferCollection([]);
        }
    };

    bindSearchAggregator([$emptyProvider]);

    $response = $this->getJson('/api/v1/flights/search?'.http_build_query([
        'origin' => 'CAI',
        'destination' => 'DXB',
        'date' => now()->addMonth()->format('Y-m-d'),
        'adults' => 1,
    ]));

    $response->assertOk()
        ->assertJsonPath('data', []);
});

it('returns the error contract for an unknown API route', function () {
    $this->getJson('/api/v1/unknown')
        ->assertNotFound()
        ->assertExactJson([
            'code' => 'http_error',
            'message' => 'The requested API resource could not be handled.',
            'details' => [],
        ]);
});

it('returns the validation error contract', function () {
    bindSearchAggregator([]);

    $response = $this->getJson('/api/v1/flights/search?'.http_build_query([
        'origin' => 'cai',
        'destination' => 'DXB',
        'date' => now()->subDay()->format('Y-m-d'),
    ]));

    $response->assertUnprocessable()
        ->assertJson([
            'code' => 'validation_error',
            'message' => 'The submitted search criteria are invalid.',
        ])
        ->assertJsonStructure([
            'code',
            'message',
            'details' => [
                'origin',
                'date',
                'adults',
            ],
        ]);
});

it('returns the provider error contract when every provider fails', function () {
    $failingProvider = new class implements Searchable
    {
        public function search(SearchCriteria $criteria): FlightOfferCollection
        {
            throw new ProviderException('Supplier failed.');
        }
    };

    bindSearchAggregator([$failingProvider]);

    $response = $this->getJson('/api/v1/flights/search?'.http_build_query([
        'origin' => 'CAI',
        'destination' => 'DXB',
        'date' => now()->addMonth()->format('Y-m-d'),
        'adults' => 1,
    ]));

    $response->assertStatus(503)
        ->assertExactJson([
            'code' => 'provider_error',
            'message' => 'Flight search is temporarily unavailable.',
            'details' => [],
        ]);
});
