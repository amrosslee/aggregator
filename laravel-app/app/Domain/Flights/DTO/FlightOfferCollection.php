<?php

namespace App\Domain\Flights\DTO;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/** @implements IteratorAggregate<int, FlightOffer> */
final readonly class FlightOfferCollection implements Countable, IteratorAggregate
{
    /** @param list<FlightOffer> $offers */
    public function __construct(private array $offers = []) {}

    /** @return list<FlightOffer> */
    public function all(): array
    {
        return $this->offers;
    }

    public function count(): int
    {
        return count($this->offers);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->offers);
    }
}
