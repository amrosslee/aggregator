<?php

namespace App\Http\Resources;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Customer $customer */
        $customer = $this->resource;
        /** @var User $user */
        $user = $customer->user;

        return [
            'id' => $customer->id,
            'name' => $user->name,
            'email' => $user->email,
            'gender' => $customer->gender,
            'prefered_language_id' => $customer->language,
            'prefered_country_id' => $customer->country,
            'prefered_currency' => $customer->currency,
            'phone_code' => $customer->phone_code,
            'phone_number' => $customer->phone_number,
        ];
    }
}
