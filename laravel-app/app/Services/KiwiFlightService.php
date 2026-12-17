<?php

namespace App\Services;

use App\Http\Requests\SearchRequest;
use App\Http\Resources\FlightResource;
use App\Interfaces\Searchable;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class KiwiFlightService implements Searchable
{
    private string $apiToken;

    public function __construct()
    {
        $this->apiToken = (string) config('services.kiwi.token');
    }

    public function search(SearchRequest $searchRequest): AnonymousResourceCollection
    {
        $searchRequest->validate([
        ]);
        $parameters = $this->formatParameters($searchRequest);
        $link = 'https://api.tequila.kiwi.com/v2/search';
        $result = Http::asForm()
            ->withHeaders([
                'Content-Type' => 'application/json',
                'apikey' => $this->apiToken,
            ])
            ->withQueryParameters($parameters)
            ->get($link)
            ->collect();

        return $this->formatResponse($result);
    }

    private function formatParameters(SearchRequest $searchRequest): array
    {
        $parameters = $searchRequest->all();
        $parameters['date_from'] = Carbon::parse($searchRequest->date_from)->format('d/m/Y');
        $parameters['date_to'] = Carbon::parse($searchRequest->date_to)->format('d/m/Y');
        $parameters['return_from'] = Carbon::parse($searchRequest->return_from)->format('d/m/Y');
        $parameters['return_to'] = Carbon::parse($searchRequest->return_to)->format('d/m/Y');
        $parameters['selected_cabins'] = self::getClassLetter($parameters['class']);
        $parameters['max_stopovers'] = $parameters['is_direct'] == true ? 3 : 0;

        return $parameters;
    }

    public function formatResponse(Collection $result): AnonymousResourceCollection
    {
        $result = $result->toArray();
        if (empty($result['data']) || ! empty($result['error'])) {
            // return response()->json([
            //     'error' => $result['error'],
            //     'status' => $result['status'],
            //     'data' => null,
            //     'success' => false
            // ]);
            return FlightResource::collection([[
                'link' => null,
                'price' => null,
                'price_info' => null,
                'brand' => 'KIWI',
                'brand_icon' => config('weghat-settings.enabled_services.KIWI.logo'),
                'duration' => null,
                'segments' => [],
            ]]);
        } else {
            $data = [];
            foreach ($result['data'] as $singleResult) {
                $resultRow = [];
                $resultRow['link'] = $singleResult['deep_link'];
                $resultRow['price'] = $singleResult['price'];
                $resultRow['price_info'] = $singleResult['fare'];
                $resultRow['brand'] = 'KIWI';
                $resultRow['brand_icon'] = config('weghat-settings.enabled_services.KIWI.logo');
                $resultRow['duration'] = intval($singleResult['duration']['total']) / 60;
                foreach ($singleResult['route'] as $route) {
                    $segment['flight_number'] = $route['flight_no'];
                    $segment['airline'] = 'https://images.kiwi.com/airlines/32x32/'.$route['airline'].'.png?default=airline.png'; // http://pics.avs.io/200/200/UN.png
                    $segment['cabin'] = $route['fare_category'];
                    $segment['from'] = [
                        'airport' => $route['flyFrom'],
                        'date' => Carbon::parse($route['local_departure'])->format('d-m-yyyy'),
                        'time' => Carbon::parse($route['local_departure'])->format('H:i:s'),
                    ];
                    $segment['to'] = [
                        'airport' => $route['flyTo'],
                        'date' => Carbon::parse($route['local_arrival'])->format('dd-mm-yy'),
                        'time' => Carbon::parse($route['local_arrival'])->format('H:i:s'),
                    ];
                    $resultRow['segments'][] = $segment;
                }
                $data[] = $resultRow;
            }

            return FlightResource::collection($data);
        }
    }

    private static function getClassLetter(string $parameterClass): string
    {
        return match ($parameterClass) {
            'E' => 'M',
            'P' => 'W',
            'B' => 'C',
            'F' => 'F',
            default => 'M',
        };
    }
}
