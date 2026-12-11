<?php

declare(strict_types=1);

use Laravel\Sanctum\Sanctum;

return [
    'stateful' => array_values(array_filter(array_map('trim', explode(',', env(
        'SANCTUM_STATEFUL_DOMAINS',
        'localhost,localhost:8080,127.0.0.1,127.0.0.1:8080,'.Sanctum::currentApplicationUrlWithPort(),
    ))))),
    'guard' => ['web'],
    'expiration' => 1440,
];
