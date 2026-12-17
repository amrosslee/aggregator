<?php

namespace App\Http\Controllers\Api\V1;

use Http;

class GetUserLocationByIp
{
    public function __invoke(string $ip)
    {
        $response = Http::get('https://www.travelpayouts.com/whereami?locale=ru&callback=useriata&ip='.$ip);

        return response()->json($response);

    }
}
