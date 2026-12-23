<?php

namespace App\Http\Resources;

use App\Domain\Flights\DTO\FlightOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FlightOffer */
class FlightOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'price' => ['amount' => $this->price->amount, 'currency' => $this->price->currency],
            'stops' => $this->stops(),
            'duration_minutes' => $this->durationMinutes(),
            'segments' => collect($this->segments)->map(fn ($s) => [
                'from' => $s->origin,
                'to' => $s->destination,
                'departs_at' => $s->departsAt->format(DATE_ATOM),
                'arrives_at' => $s->arrivesAt?->format(DATE_ATOM),
                'carrier' => $s->carrier,
                'carrier_name' => $s->carrierName,
                'flight_number' => $s->flightNumber,
            ]),
        ];
    }
}
