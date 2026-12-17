<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'gender',
        'prefered_language_id',
        'prefered_country_id',
        'prefered_currency',
        'phone_code',
        'phone_number',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'prefered_language_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'prefered_country_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'prefered_currency');
    }
}
