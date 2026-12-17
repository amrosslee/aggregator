<?php

declare(strict_types=1);

namespace App\Models;

class GoToGateBrand
{
    public string $language;

    public string $country;

    public string $currency;

    public string $brandName;

    /**
     * @param  array{currency: string, language: string, country: string, brandName: string}  $data
     */
    public function __construct(array $data)
    {
        $this->currency = $data['currency'];
        $this->language = $data['language'];
        $this->country = $data['country'];
        $this->brandName = $data['brandName'];
    }

    public function checkAvailability(): bool
    {
        $available = config('weghat-settings.gotogate_brands.'.$this->brandName);

        return is_array($available) && in_array([
            'country' => $this->country,
            'language' => $this->language,
            'currency' => $this->currency,
        ], $available, true);
    }

    public function getDefaults(): array
    {
        return match ($this->brandName) {
            'radissonhotels' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'businessclass' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'flightnetwork' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'travelpartner' => ['country' => 'FI', 'language' => 'fi', 'currency' => 'EUR'],
            'flygvaruhuset' => ['country' => 'SE', 'language' => 'sv', 'currency' => 'SEK'],
            'travelfinder' => ['country' => 'SE', 'language' => 'sv', 'currency' => 'SEK'],
            'airtickets24' => ['country' => 'FR', 'language' => 'fr', 'currency' => 'EUR'],
            'pamediakopes' => ['country' => 'CY', 'language' => 'en', 'currency' => 'EUR'],
            'travelstart' => ['country' => 'DE', 'language' => 'de', 'currency' => 'EUR'],
            'supersaver' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'gotogate' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'booking' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'budjet' => ['country' => 'SE', 'language' => 'sv', 'currency' => 'SEK'],
            'flyfar' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'goleif' => ['country' => 'DK', 'language' => 'da', 'currency' => 'DKK'],
            'mytrip' => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
            'seat24' => ['country' => 'DE', 'language' => 'de', 'currency' => 'EUR'],
            'avion' => ['country' => 'RO', 'language' => 'ro', 'currency' => 'EUR'],
            'trip' => ['country' => 'AE', 'language' => 'en', 'currency' => 'AED'],
            default => ['country' => 'US', 'language' => 'en', 'currency' => 'USD'],
        };
    }
}
