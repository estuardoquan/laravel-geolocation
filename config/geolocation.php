<?php

return [
    'models' => [
        'address' => \EQ\Laravel\Geolocation\Models\Address::class,
        'map' => \EQ\Laravel\Geolocation\Models\Map::class,
    ],
    'table_names' => [
        'addresses' => 'addresses',
        'model_has_addresses' => 'model_has_addresses',
        'maps' => 'maps',
    ],
    'column_names' => [
        'address_pivot_key' => null, // default 'address_id',
        'model_morph_key' => 'model_id',
    ],
    'events_enabled' => false,
    'cache' => [
        'expiration_time' => \DateInterval::createFromDateString('24 hours'),
        'key' => 'laravel.geolocation.cache',
        'store' => 'default',
        'column_names_except' => ['created_at', 'updated_at'],
    ],
];
