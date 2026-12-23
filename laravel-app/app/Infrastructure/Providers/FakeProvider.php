<?php

namespace App\Infrastructure\Providers;

use App\Domain\Flights\Contracts\Searchable;
use App\Domain\Flights\DTO\FlightOffer;
use App\Domain\Flights\DTO\FlightOfferCollection;
use App\Domain\Flights\DTO\Money;
use App\Domain\Flights\DTO\SearchCriteria;
use App\Domain\Flights\DTO\Segment;

final class FakeProvider implements Searchable
{
    public function search(SearchCriteria $criteria): FlightOfferCollection
    {
        // Deterministic: the same criteria always produce the same offers.
        $seed = crc32($criteria->cacheKey());
        $offers = [];

        foreach (['MS', 'EK', 'QR'] as $i => $carrier) {
            $depart = $criteria->departureDate->setTime(6 + $i * 4, 30);
            $direct = $i !== 2;                       // third offer has one stop
            $price = 15000 + (($seed >> ($i * 3)) % 40000);

            $segments = $direct
                ? [new Segment($criteria->origin, $criteria->destination, $depart, $depart->modify('+3 hours'), $carrier, $carrier.(100 + $i))]
                : [
                    new Segment($criteria->origin, 'DOH', $depart, $depart->modify('+2 hours'), $carrier, $carrier.'201'),
                    new Segment('DOH', $criteria->destination, $depart->modify('+4 hours'), $depart->modify('+6 hours'), $carrier, $carrier.'202'),
                ];

            $offers[] = new FlightOffer("fake-{$seed}-{$i}", 'fake', new Money($price, $criteria->currency), $segments);
        }

        return new FlightOfferCollection($offers);
    }
}
