<?php

use App\Infrastructure\Providers\AviasalesProvider;
use App\Infrastructure\Providers\FakeProvider;

return [
    // Full class names, not strings built at runtime.
    'providers' => [
        FakeProvider::class,
        AviasalesProvider::class,
    ],
];
