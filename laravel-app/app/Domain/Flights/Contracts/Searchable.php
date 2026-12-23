<?php

namespace App\Domain\Flights\Contracts;

use App\Domain\Flights\DTO\FlightOfferCollection;
use App\Domain\Flights\DTO\SearchCriteria;
use App\Domain\Flights\Exceptions\ProviderException;

interface Searchable
{
    /** @throws ProviderException when the supplier fails, times out, or returns bad data */
    public function search(SearchCriteria $criteria): FlightOfferCollection;
}
