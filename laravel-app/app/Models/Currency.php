<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasFactory;

    public static function default(): Currency
    {
        $countryId = Country::where('iso3', 'USA')->first()->id;

        return Currency::where(['code' => 'USD', 'country_id' => $countryId])->first();
    }
}
