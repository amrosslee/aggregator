<?php

namespace App\Domain\Flights\Services;

use App\Domain\Flights\Contracts\Searchable;
use App\Domain\Flights\DTO\FlightOfferCollection;
use App\Domain\Flights\DTO\SearchCriteria;
use App\Domain\Flights\Exceptions\ProviderException;
use Psr\Log\LoggerInterface;

final class SearchAggregator
{
    /** @param list<Searchable> $providers */
    public function __construct(
        private readonly array $providers,
        private readonly LoggerInterface $logger,
    ) {}

    public function search(SearchCriteria $criteria): FlightOfferCollection
    {
        $offers = [];
        $failures = 0;

        foreach ($this->providers as $provider) {
            try {
                array_push($offers, ...$provider->search($criteria)->all());
            } catch (ProviderException $e) {
                $failures++;
                $this->logger->warning('Flight provider failed', [
                    'provider' => $provider::class,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($this->providers !== [] && $failures === count($this->providers)) {
            throw new ProviderException('All flight providers failed.');
        }

        return new FlightOfferCollection($offers);
    }
}
