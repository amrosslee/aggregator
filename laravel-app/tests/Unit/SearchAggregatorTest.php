<?php

use App\Domain\Flights\Contracts\Searchable;
use App\Domain\Flights\DTO\FlightOfferCollection;
use App\Domain\Flights\DTO\SearchCriteria;
use App\Domain\Flights\Exceptions\ProviderException;
use App\Domain\Flights\Services\SearchAggregator;
use App\Infrastructure\Providers\FakeProvider;
use Psr\Log\NullLogger;

// tests/Unit/SearchAggregatorTest.php (Pest)
it('tolerates one failing provider', function () {
    $failing = new class implements Searchable
    {
        public function search(SearchCriteria $c): FlightOfferCollection
        {
            throw new ProviderException('down');
        }
    };

    $aggregator = new SearchAggregator([$failing, new FakeProvider], new NullLogger);
    $criteria = new SearchCriteria('CAI', 'DXB', new DateTimeImmutable('+7 days'));

    expect($aggregator->search($criteria))->toHaveCount(3);
});
