<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FlightResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            // "data" => [
            // 'error' => $this->whenNotNull($this['error']),
            // 'status' => $request['status'],
            // 'data' => [
            'link' => $this['link'],
            'price' => $this['price'],
            'price_info' => $this['price_info'],
            'brand' => $this['brand'],
            'brand_icon' => $this['brand_icon'],
            'duration' => $this['duration'],
            'segments' => $this['segments'],
            // ],
            // 'success' => false,
            // ]
        ];
    }
}
