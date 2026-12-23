<?php

namespace App\Domain\Flights\DTO;

final readonly class Money
{
    public function __construct(
        public int $amount,      // minor units: 12900 = 129.00
        public string $currency,
    ) {}
}
