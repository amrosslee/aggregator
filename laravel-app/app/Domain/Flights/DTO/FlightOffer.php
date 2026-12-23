<?php

namespace App\Domain\Flights\DTO;

final readonly class FlightOffer
{
    /** @param list<Segment> $segments outbound journey, in order */
    public function __construct(
        public string $id,
        public string $provider,
        public Money $price,
        public array $segments,
    ) {}

    public function stops(): int
    {
        return max(0, count($this->segments) - 1);
    }

    public function durationMinutes(): ?int
    {
        if ($this->segments === []) {
            return null;
        }

        $first = $this->segments[0];
        $last = $this->segments[array_key_last($this->segments)];

        if ($last->arrivesAt === null) {
            return null;
        }

        return intdiv($last->arrivesAt->getTimestamp() - $first->departsAt->getTimestamp(), 60);
    }
}
