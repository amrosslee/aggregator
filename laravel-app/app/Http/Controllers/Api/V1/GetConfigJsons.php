<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class GetConfigJsons
{
    public function __invoke(?string $locale = 'en'): Response
    {
        $links = [
            'countries' => "https://api.travelpayouts.com/data/$locale/countries.json",
            'cities' => "https://api.travelpayouts.com/data/$locale/cities.json",
            'airports' => "https://api.travelpayouts.com/data/$locale/airports.json",
            'airlines' => "https://api.travelpayouts.com/data/$locale/airlines.json",
        ];
        $result = [];
        foreach ($links as $key => $value) {
            $token = (string) config('services.travelpayouts.token');
            $result[$key] = Http::withHeader('X-Access-Token', $token)->get($value)->json();
        }

        return response($result);
    }
}
