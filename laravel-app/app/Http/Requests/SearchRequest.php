<?php

namespace App\Http\Requests;

use App\Domain\Flights\DTO\SearchCriteria;
use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'origin' => ['required', 'regex:/^[A-Z]{3}$/'],
            'destination' => ['required', 'regex:/^[A-Z]{3}$/', 'different:origin'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'return_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'adults' => ['sometimes', 'integer', 'min:1', 'max:9'],
            'cabin' => ['sometimes', 'in:economy,premium_economy,business,first'],
            'currency' => ['sometimes', 'regex:/^[A-Z]{3}$/'],
            /*
            'curr' => 'string',
            'fly_from' => ['required', 'string'],
            'fly_to' => 'string',
            'date_from' => ['required', 'string'],
            'date_to' => ['required', 'string'],
            'return_from' => 'string',
            'return_to' => 'string',
            'adults' => 'integer',
            'children' => 'integer',
            'infants' => 'integer',
            'class' => 'string',
            'sort' => 'string',
            'limit' => 'integer',
            'is_direct' => 'boolean',
            'lang' => '',

            'partner_market' => 'string',
            'locale' => 'string',
            'price_from' => 'integer',
            'price_to' => 'integer',
            'select_airlines' => 'string',
            'select_airlines_exclude' => 'boolean',
            // 'nights_in_dst_from' => 'integer',
            // 'nights_in_dst_to' => 'integer',
            // 'max_fly_duration' => 'integer',
            // 'ret_from_diff_city' => 'boolean',
            // 'ret_to_diff_city' => 'boolean',
            // 'one_for_city' => 'integer',
            // 'one_per_date' => 'integer',
            // 'mix_with_cabins' => 'string',
            // 'adult_hold_bag' => 'string',
            // 'adult_hand_bag' => 'string',
            // 'child_hold_bag' => 'string',
            // 'child_hand_bag' => 'string',
            // 'fly_days' => 'string',
            // 'fly_days_type' => 'string',
            // 'ret_fly_days' => 'string',
            // 'ret_fly_days_type' => 'string',
            // 'only_working_days' => 'boolean',
            // 'only_weekends' => 'boolean',
            // 'dtime_from' => 'string',
            // 'dtime_to' => 'string',
            // 'atime_from' => 'string',
            // 'atime_to' => 'string',
            // 'ret_dtime_from' => 'string',
            // 'ret_dtime_to' => 'string',
            // 'ret_atime_from' => 'string',
            // 'ret_atime_to' => 'string',
            // 'stopover_from' => 'string',
            // 'stopover_to' => 'string',
            // 'max_stopovers' => 'integer',
            // 'max_sector_stopovers' => 'integer',
            // 'conn_on_diff_airport' => 'integer',
            // 'ret_from_diff_airport' => 'integer',
            // 'ret_to_diff_airport' => 'integer',
            // 'select_stop_airport' => 'string',
            // 'select_stop_airport_exclude' => 'boolean',
            // 'enable_vi' => 'boolean',
            */
        ];
    }

    public function toCriteria(): SearchCriteria
    {
        $data = $this->validated();

        return new SearchCriteria(
            origin: $data['origin'],
            destination: $data['destination'],
            departureDate: new DateTimeImmutable($data['date']),
            returnDate: isset($data['return_date']) ? new DateTimeImmutable($data['return_date']) : null,
            adults: $data['adults'] ?? 1,
            cabin: $data['cabin'] ?? 'economy',
            currency: $data['currency'] ?? 'USD',
        );
    }
}
