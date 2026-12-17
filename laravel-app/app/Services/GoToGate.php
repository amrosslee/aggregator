<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Requests\SearchRequest;
use App\Http\Resources\FlightResource;
use App\Interfaces\Searchable;
use App\Models\GoToGateBrand;
use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class GoToGate implements Searchable
{
    private string $apiToken;

    private string $username;

    private string $password;

    public function __construct()
    {
        $this->apiToken = (string) config('services.gotogate.token');

        $this->username = (string) config('services.gotogate.username');

        $this->password = (string) config('services.gotogate.password');
    }

    public function search(SearchRequest $searchRequest): AnonymousResourceCollection
    {
        $parameters = $this->formatGeneralParameters($searchRequest);
        $brands = array_keys(config('weghat-settings.gotogate_brands'));
        $headers = ['Authorization' => ['Basic '.base64_encode("$this->username:$this->password")]];
        $reqs = [];
        foreach ($brands as $brand) {
            $brandData = "weghat-settings.gotogate_brands.$brand";
            $goToGateBrand = new GoToGateBrand([
                'currency' => $searchRequest->curr,
                'language' => $searchRequest->lang,
                'country' => $searchRequest->country,
                'brandName' => $brand,
            ]);
            if (! $goToGateBrand->checkAvailability()) {
                $data = $goToGateBrand->getDefaults();
                $parameters['country'] = $data['country'];
                $parameters['customerLanguage'] = $data['language'];
                $parameters['customerCurrency'] = $data['currency'];
            }
            $parameters['brand'] = $brand;
            $reqs[$brand] = $parameters;
        }
        $responses = Http::pool(function (Pool $pool) use ($headers, $reqs) {
            foreach ($reqs as $brand => $parameters) {
                $pool->as($brand)
                    ->asForm()
                    ->withHeaders($headers)
                    ->withQueryParameters($parameters)
                    ->get('https://api.etraveli.com/ws/ultrasearch/2.0/weghat');
            }
        });
        $result = collect($responses);

        return $this->formatResponse($result);
    }

    private function formatGeneralParameters($searchRequest): array
    {
        $travellers = self::formatTravellersString($searchRequest->adults, $searchRequest->children, $searchRequest->infants);
        $bounds = $searchRequest->fly_from.$searchRequest->fly_to.Carbon::parse($searchRequest->date_from)->format('Y-m-d');
        $bounds .= $searchRequest->is_direct == true ? '' : ','.$searchRequest->fly_to.$searchRequest->fly_from.Carbon::parse($searchRequest->return_from)->format('Y-m-d');
        $parameters['country'] = $searchRequest->country;
        $parameters['bounds'] = $bounds;
        $parameters['travellers'] = $travellers;
        $parameters['cabin'] = self::getClassLetter($searchRequest->class);
        $parameters['format'] = 'JSON';
        $parameters['onlyDirectFlights'] = $searchRequest->is_direct == true ? true : false;
        $parameters['origin'] = 'UAE';
        $parameters['searchScenario'] = 'CUSTOMER_REQUEST';
        $parameters['responseUsage'] = 'PRICE_COMPARISON';
        $parameters['applicationType'] = 'native';
        $parameters['deviceType'] = $searchRequest->userAgent();
        $parameters['customerLanguage'] = $searchRequest->lang;
        $parameters['customerCurrency'] = $searchRequest->curr;
        $parameters['token'] = $this->apiToken;
        $parameters['maxResult'] = $searchRequest->limit;

        return $parameters;
    }

    public function formatResponse(Collection $result): AnonymousResourceCollection
    {
        $data = [];
        foreach ($result as $brand => $brandResult) {
            $brandResults = $brandResult->collect()->toArray();
            if (empty($brandResults) || array_key_exists('message', $brandResults)) {
                $data[] = [
                    'link' => null,
                    'price' => null,
                    'price_info' => null,
                    'brand' => $brand,
                    'brand_icon' => config("weghat-settings.gotogate_brands_logos.$brand"),
                    'duration' => null,
                    'segments' => [],
                ];

                continue;
            }
            foreach ($brandResults['offers']['offer'] as $singleResult) {
                $resultRow = [];
                $resultRow['link'] = $singleResult['url'];
                $resultRow['price'] = $singleResult['price'];
                $resultRow['price_info'] = $singleResult['flightPriceInfo']['travellerPrice'];
                $resultRow['brand'] = $brand;
                $resultRow['brand_icon'] = config("weghat-settings.gotogate_brands_logos.$brand");
                // $resultRow["duration"] = intval($singleResult['duration']['total']) / 60;
                $interval = 0;
                foreach ($singleResult['bound'] as $routes) {
                    $resultRow['duration'] = $routes['travelTime'];
                    foreach ($routes['segment'] as $route) {
                        $segment['flight_number'] = $route['flight'];
                        $segment['airline'] = array_key_exists('operatingCarrier', $route) ? 'https://images.kiwi.com/airlines/32x32/'.$route['operatingCarrier'].'.png' : 'https://images.kiwi.com/airlines/32x32/airline.png'; // http://pics.avs.io/200/200/UN.png
                        $segment['cabin'] = $route['cabin'];
                        $segment['from'] = [
                            'airport' => $route['from']['iata'],
                            'date' => Carbon::parse($route['from']['date'])->format('d-m-yyyy'),
                            'time' => Carbon::parse($route['from']['time'])->format('H:i:s'),
                        ];
                        $segment['to'] = [
                            'airport' => $route['to']['iata'],
                            'date' => Carbon::parse($route['to']['date'])->format('dd-mm-yy'),
                            'time' => Carbon::parse($route['to']['time'])->format('H:i:s'),
                        ];
                        $resultRow['segments'][] = $segment;
                        // travelTime
                    }
                }
                $data[] = $resultRow;
            }
        }

        return FlightResource::collection($data);
    }

    private static function getClassLetter(string $parameterClass): string
    {
        return match ($parameterClass) {
            'E' => 'Y',
            'P' => 'S',
            'B' => 'C',
            'F' => 'F',
            default => 'Y',
        };
    }

    private static function formatTravellersString($adults, $children = null, $infants = null): string
    {
        $string = '';
        for ($i = 1; $i <= intval($adults); $i++) {
            $string .= "t$i,";
        }
        if (! empty($children) && $children != 0) {
            for ($i = 1; $i <= intval($children); $i++) {
                $string .= "c$i:10,";
            }
        }
        if (! empty($infants) && $infants != 0) {
            for ($i = 1; $i <= intval($infants); $i++) {
                $string .= "i$i:1,";
            }
        }
        if (str_ends_with($string, ',')) {
            $string = substr($string, 0, -1);
        }

        return $string;
    }
}
