<?php

namespace App\Services;

use App\Http\Requests\SearchRequest;
use App\Http\Resources\FlightResource;
use App\Interfaces\Searchable;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Aviasales extends SuperWingsBaseService implements Searchable
{
    public function __construct()
    {
        $this->baseLink = 'https://tp.media/r?marker=534482&trs=309210&p=4114&u=https://aviasales.com&campaign_id=100';
        // 'https://tp.media/r?marker=534482&trs=309210&p=4114&u=https%3A%2F%2Faviasales.com%2Fsearch%2FMAD2807BCN26081%3Ft%3DVY17222061001722210900000080MADBCN17246571001724662200000085BCNMAD_f5a9bf5c560d64fec89c44efbfcf31ec_6224%26search_date%3D14052024%26expected_price_uuid%3D26d969ab-032c-4d29-837d-c958816f8a00%26expected_price_source%3Dshare%26expected_price_currency%3Drub%26expected_price%3D6207&campaign_id=100'

        $this->apiToken = (string) config('services.aviasales.token');

        $this->myPartnerId = (string) config('services.aviasales.partner_id');
    }

    public function search(SearchRequest $searchRequest): AnonymousResourceCollection
    {
        $parameters = $searchRequest->all();
        if (! array_key_exists('type', $parameters)) {
            $parameters['type'] = '';
        }
        match ($parameters['type']) {
            'all' => $result = $this->defaultSearch($parameters),
            'cheapest' => $result = $this->cheapestSearch($parameters),
            'direct' => $result = $this->directSearch($parameters),
            default => $result = $this->defaultSearch($parameters),
        };

        return $this->formatResponse($result);
    }

    private function cheapestSearch(array $parameters)
    {
        $origin = $parameters['origin']; // LON
        $destination = $parameters['destination']; // CAI
        $departure_date = $parameters['departure_date'] ?? ''; // yyyy-mm
        $return_date = $parameters['return_date'] ?? ''; // yyyy-mm
        $currency = $parameters['currency'] ?? 'usd';
        $page = $parameters['page'] ?? 1;
        $link = 'http://api.travelpayouts.com/v1/prices/cheap?';
        $link .= "origin=$origin";
        $link .= "&destination=$destination";
        $link .= "&depart_date=$departure_date";
        $link .= "&return_date=$return_date";
        $link .= "&token=$this->apiToken";
        $link .= "&currency=$currency";
        $link .= "&page=$page";

        return Http::withHeaders(['Content-Type' => 'application/json'])->get($link)->collect();
    }

    private function defaultSearch($parameters)
    {
        $origin = $parameters['fly_from']; // LON
        $destination = $parameters['fly_to']; // CAI
        $departure_date = $parameters['date_from'] ?? ''; // yyyy-mm
        $return_date = $parameters['return_from'] ?? ''; // yyyy-mm
        $currency = $parameters['currency'] ?? 'usd';
        $page = $parameters['page'] ?? 1;
        $sorting = $parameters['sorting'] ?? 'price';
        $direct = $parameters['direct'] ?? false;
        $itemsPerPage = $parameters['per_page'] ?? 30;
        $oneWay = $parameters['one_way'] ?? false;

        $link = 'https://api.travelpayouts.com/aviasales/v3/prices_for_dates';
        $link .= "?origin=$origin";
        $link .= "&destination=$destination";
        $link .= "&departure_at=$departure_date";
        $link .= "&return_at=$return_date";
        $link .= '&unique=false';
        $link .= "&sorting=$sorting"; // price or route
        $link .= "&direct=$direct"; // true or false
        $link .= "&currency=$currency";
        $link .= "&limit=$itemsPerPage";
        $link .= "&page=$page"; // 1
        $link .= "&one_way=$oneWay"; // true or false
        $link .= "&token=$this->apiToken";

        return Http::withHeaders(['Content-Type' => 'application/json'])->get($link)->collect();
    }

    private function directSearch(array $parameters)
    {
        $origin = $parameters['origin']; // LON
        $destination = $parameters['destination']; // CAI
        $departure_date = $parameters['departure_date'] ?? ''; // yyyy-mm
        $return_date = $parameters['return_date'] ?? ''; // yyyy-mm
        $currency = $parameters['currency'] ?? 'usd';
        $page = $parameters['page'] ?? 1;
        $link = 'http://api.travelpayouts.com/v1/prices/direct?';
        $link .= "origin=$origin";
        $link .= "&destination=$destination";
        $link .= "&depart_date=$departure_date";
        $link .= "&return_date=$return_date";
        $link .= "&token=$this->apiToken";
        $link .= "&currency=$currency";
        $link .= "&page=$page";

        return Http::withHeaders(['Content-Type' => 'application/json'])->get($link)->collect();
    }

    public function formatResponse(Collection $result): AnonymousResourceCollection
    {
        $result = $result->toArray();
        if (empty($result['data']) || $result['success'] === false || ! empty($result['error'])) {
            return FlightResource::collection([[
                'link' => null,
                'price' => null,
                'price_info' => null,
                'brand' => 'SuperWingz',
                'brand_icon' => config('weghat-settings.enabled_services.SW.logo'),
                'duration' => null,
                'segments' => [],
            ]])->additional([
                'error' => $result['error'] ?? '',
                'status' => $result['status'] ?? '',
                'success' => $result['success'] ?? '',
            ]);
            // return response()->json([
            //     'error' => $result['error'],
            //     'status' => $result['status'],
            //     'data' => $result['data'],
            //     'success' => false,
            // ]);
        } else {
            $data = [];
            foreach ($result['data'] as $singleResult) {
                $resultRow = [];
                $resultRow['link'] = 'https://www.superwingz.com'.$singleResult['link'];
                $resultRow['price'] = $singleResult['price'];
                $resultRow['price_info'] = $singleResult['price'];
                $resultRow['brand'] = 'SuperWingz';
                $resultRow['brand_icon'] = config('weghat-settings.enabled_services.KIWI.logo');
                $resultRow['duration'] = intval($singleResult['duration']);
                $segment['flight_number'] = $singleResult['flight_number'];
                $segment['airline'] = 'https://images.kiwi.com/airlines/32x32/'.$singleResult['airline'].'.png?default=airline.png'; // http://pics.avs.io/200/200/UN.png
                $segment['cabin'] = null;
                $segment['from'] = [
                    'airport' => $singleResult['origin_airport'],
                    'date' => Carbon::parse($singleResult['departure_at'])->format('d-m-yyyy'),
                    'time' => Carbon::parse($singleResult['departure_at'])->format('H:i:s'),
                ];
                $segment['to'] = [
                    'airport' => $singleResult['destination_airport'],
                    'date' => Carbon::parse($singleResult['return_at'])->format('dd-mm-yy'),
                    'time' => Carbon::parse($singleResult['return_at'])->format('H:i:s'),
                ];
                $resultRow['segments'][] = $segment;
                $data[] = $resultRow;
            }

            return FlightResource::collection($data);
        }
    }
}
