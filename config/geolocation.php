<?php

return [
    'models' => [

        /*
         * When using the "HasAddresses" trait from this package, we need to know which
         * Eloquent model should be used to retrieve your addresses. Of course, it
         * is often just the "Address" model but you may use whatever you like.
         *
         * The model you want to use as the "Address" model needs to implement the
         * `EQ\Laravel\Geolocation\Contracts\Address` contract.
         */

        'address' => \EQ\Laravel\Geolocation\Models\Address::class,

        /*
         * The Eloquent model for a Google place (table "maps"). An address belongs
         * to one map; a map has many addresses.
         */

        'map' => \EQ\Laravel\Geolocation\Models\Map::class,
    ],
    'table_names' => [

        /*
         * When using the "HasAddresses" trait from this package, we need to know which
         * table should be used to retrieve your addresses. We have chosen a basic
         * default value but you may easily change it to any table you like.
         */

        'addresses' => 'addresses',

        /*
         * When using the "HasAddresses" trait from this package, we need to know which
         * table should be used to retrieve your models addresses. We have chosen a
         * basic default value but you may easily change it to any table you like.
         */

        'model_has_addresses' => 'model_has_addresses',

        /*
         * Table for Google places: place_id (Google's ID) and place_hash (its sha256,
         * unique). Addresses reference it through map_id.
         */

        'maps' => 'maps',
    ],
    'column_names' => [

        /*
         * Change this if you want to name the related pivots other than defaults
         */

        'address_pivot_key' => null, // default 'address_id',



        /*
         * Change this if you want to name the related model primary key other than
         * `model_id`.
         *
         * For example, this would be nice if your primary keys are all UUIDs. In
         * that case, name this `model_uuid`.
         */

        'model_morph_key' => 'model_id',
    ],

    /*
     * Events will fire when an address is assigned/unassigned:
     * \EQ\Laravel\Geolocation\Events\AddressAttached
     * \EQ\Laravel\Geolocation\Events\AddressDetached
     *
     * To enable, set to true, and then create listeners to watch these events.
     */

    'events_enabled' => false,

    /* Cache-specific settings */

    'cache' => [

        /*
         * Maps (Google places) are cached one entry per map, keyed by place_hash,
         * for 24 hours by default. Addresses are not cached.
         */

        'expiration_time' => \DateInterval::createFromDateString('24 hours'),

        /*
         * Prefix of the map cache keys. This key holds the cache generation;
         * forgetting it invalidates every cached map.
         */

        'key' => 'estuardoquan.geolocations.cache',

        /*
         * You may optionally indicate a specific cache driver to use for map caching
         * using any of the `store` drivers listed in the cache.php config
         * file. Using 'default' here means to use the `default` set in cache.php.
         */

        'store' => 'default',
    ],
];
