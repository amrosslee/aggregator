<?php

namespace App\Domain\Flights\DTO;

use DateTimeImmutable;

final readonly class SearchCriteria
{
    public function __construct(
        public string $origin,            // IATA, e.g. "CAI"
        public string $destination,       // IATA, e.g. "DXB"
        public DateTimeImmutable $departureDate,
        public ?DateTimeImmutable $returnDate = null,
        public int $adults = 1,
        public string $cabin = 'economy',
        public string $currency = 'USD',
    ) {}

    /** Stable key for caching the supplier fetch (filters are deliberately excluded). */
    public function cacheKey(): string
    {
        return 'flights:'.md5(serialize([
            $this->origin, $this->destination,
            $this->departureDate->format('Y-m-d'),
            $this->returnDate?->format('Y-m-d'),
            $this->adults, $this->cabin, $this->currency,
        ]));
    }
}
