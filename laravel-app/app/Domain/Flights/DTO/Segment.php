<?php

namespace App\Domain\Flights\DTO;

use DateTimeImmutable;

final readonly class Segment
{
    public function __construct(
        public string $origin,
        public string $destination,
        public DateTimeImmutable $departsAt,
        public ?DateTimeImmutable $arrivesAt,
        public string $carrier,        // IATA airline code
        public string $flightNumber,
        public ?string $carrierName = null,
    ) {}

    public function durationMinutes(): ?int
    {
        if ($this->arrivesAt === null) {
            return null;
        }

        return intdiv($this->arrivesAt->getTimestamp() - $this->departsAt->getTimestamp(), 60);
    }
}
