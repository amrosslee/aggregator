<?php

namespace App\Providers;

use App\Domain\Flights\Services\SearchAggregator;
use App\Infrastructure\Providers\AviasalesProvider;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

class FlightServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AviasalesProvider::class, function ($app): AviasalesProvider {
            return new AviasalesProvider(
                http: $app->make(HttpFactory::class),
                apiToken: (string) (config('services.travelpayouts.token') ?: config('services.aviasales.token', '')),
                baseUrl: (string) config('services.travelpayouts.base_url', 'https://api.travelpayouts.com'),
                timeoutSeconds: (int) config('services.travelpayouts.timeout', 5),
            );
        });

        $this->app->singleton(SearchAggregator::class, function ($app) {
            $providers = array_map(
                fn (string $class) => $app->make($class),
                config('flights.providers', [])
            );

            return new SearchAggregator($providers, $app->make(LoggerInterface::class));
        });
    }
}
