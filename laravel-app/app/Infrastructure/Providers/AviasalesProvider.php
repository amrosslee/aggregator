<?php

namespace App\Infrastructure\Providers;

use App\Domain\Flights\Contracts\Searchable;
use App\Domain\Flights\DTO\FlightOffer;
use App\Domain\Flights\DTO\FlightOfferCollection;
use App\Domain\Flights\DTO\Money;
use App\Domain\Flights\DTO\SearchCriteria;
use App\Domain\Flights\DTO\Segment;
use App\Domain\Flights\Exceptions\ProviderException;
use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Throwable;

final class AviasalesProvider implements Searchable
{
    /** @var array<string, string> */
    private array $airlineNames = [];

    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $apiToken,
        private readonly string $baseUrl = 'https://api.travelpayouts.com',
        private readonly int $timeoutSeconds = 5,
    ) {}

    public function search(SearchCriteria $criteria): FlightOfferCollection
    {
        if ($this->apiToken === '') {
            throw new ProviderException('Aviasales API token is not configured.');
        }

        $payload = $this->getJson('/v1/prices/cheap', $this->toQuery($criteria));

        if (($payload['success'] ?? null) !== true || ! is_array($payload['data'] ?? null)) {
            throw new ProviderException('Aviasales returned an invalid response payload.');
        }

        $items = $this->flattenOffers($payload['data']);
        if ($items === []) {
            return new FlightOfferCollection([]);
        }

        $airlineNames = $this->getAirlineNames();
        $fallbackCurrency = strtoupper((string) ($payload['currency'] ?? $criteria->currency));
        $offers = [];

        foreach ($items as $item) {
            $offers[] = $this->mapOffer($item, $criteria, $fallbackCurrency, $airlineNames);
        }

        return new FlightOfferCollection($offers);
    }

    /** @return array<string, string> */
    private function toQuery(SearchCriteria $criteria): array
    {
        $query = [
            'origin' => $criteria->origin,
            'destination' => $criteria->destination,
            'depart_date' => $criteria->departureDate->format('Y-m-d'),
            'currency' => strtolower($criteria->currency),
        ];

        if ($criteria->returnDate !== null) {
            $query['return_date'] = $criteria->returnDate->format('Y-m-d');
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function flattenOffers(array $data): array
    {
        $items = [];

        foreach ($data as $destination => $destinationOffers) {
            if (! is_array($destinationOffers)) {
                throw new ProviderException('Aviasales returned malformed offer data.');
            }

            foreach ($destinationOffers as $item) {
                if (! is_array($item)) {
                    throw new ProviderException('Aviasales returned a malformed offer item.');
                }

                $item['destination'] = $destination;
                $items[] = $item;
            }
        }

        return $items;
    }

    /** @param array<string, mixed> $item */
    private function mapOffer(
        array $item,
        SearchCriteria $criteria,
        string $fallbackCurrency,
        array $airlineNames,
    ): FlightOffer {
        $destination = strtoupper($this->requireString($item, ['destination']));
        $carrier = strtoupper($this->requireString($item, ['airline']));
        $rawFlightNumber = $this->requireString($item, ['flight_number']);
        $departureRaw = $this->requireString($item, ['departure_at']);

        if (! isset($item['price']) || ! is_numeric($item['price']) || (float) $item['price'] < 0) {
            throw new ProviderException('Aviasales offer is missing a valid price.');
        }

        try {
            $departsAt = new DateTimeImmutable($departureRaw);
        } catch (Throwable $e) {
            throw new ProviderException('Aviasales offer has an invalid departure timestamp.', previous: $e);
        }

        $currency = strtoupper((string) ($item['currency'] ?? $fallbackCurrency));
        $amountMinorUnits = (int) round(((float) $item['price']) * 100);
        $flightNumber = str_starts_with(strtoupper($rawFlightNumber), $carrier)
            ? strtoupper($rawFlightNumber)
            : $carrier.$rawFlightNumber;

        $idSource = implode('|', [
            $criteria->origin,
            $destination,
            $departsAt->format(DATE_ATOM),
            $flightNumber,
            $amountMinorUnits,
            $currency,
        ]);

        return new FlightOffer(
            id: 'aviasales-'.substr(sha1($idSource), 0, 16),
            provider: 'aviasales',
            price: new Money($amountMinorUnits, $currency),
            segments: [
                new Segment(
                    origin: strtoupper($criteria->origin),
                    destination: $destination,
                    departsAt: $departsAt,
                    arrivesAt: null,
                    carrier: $carrier,
                    flightNumber: $flightNumber,
                    carrierName: $airlineNames[$carrier] ?? null,
                ),
            ],
        );
    }

    /** @return array<string, string> */
    private function getAirlineNames(): array
    {
        if ($this->airlineNames !== []) {
            return $this->airlineNames;
        }

        $payload = $this->getJson('/data/en/airlines.json');

        foreach ($payload as $airline) {
            if (! is_array($airline)) {
                continue;
            }

            $iata = $airline['iata'] ?? null;
            $name = $airline['name'] ?? null;
            if (is_string($iata) && $iata !== '' && is_string($name) && $name !== '') {
                $this->airlineNames[strtoupper($iata)] = $name;
            }
        }

        return $this->airlineNames;
    }

    /** @param array<string, string|int> $query
     * @return array<string, mixed>
     */
    private function getJson(string $path, array $query = []): array
    {
        try {
            $response = $this->http
                ->baseUrl($this->baseUrl)
                ->withHeaders(['X-Access-Token' => $this->apiToken])
                ->acceptJson()
                ->timeout($this->timeoutSeconds)
                ->retry(2, 200, fn (Throwable $e): bool => $e instanceof ConnectionException, throw: false)
                ->get($path, $query);
        } catch (ConnectionException|RequestException $e) {
            throw new ProviderException('Aviasales request failed.', previous: $e);
        }

        if ($response->failed()) {
            throw new ProviderException("Aviasales returned HTTP {$response->status()}.");
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new ProviderException('Aviasales returned an invalid JSON response.');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $keys
     */
    private function requireString(array $item, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($item[$key]) && (is_string($item[$key]) || is_int($item[$key]))) {
                $value = trim((string) $item[$key]);
                if ($value !== '') {
                    return $value;
                }
            }
        }

        throw new ProviderException('Aviasales offer is missing required field: '.$keys[0].'.');
    }
}
