<?php

namespace EQ\LaravelGeolocation\Traits;

use EQ\LaravelGeolocation\GeolocationRegistrar;

trait RefreshesGeolocationCache
{
    public static function bootRefreshesGeolocationCache()
    {
        $forgerCache = function () {
            return app(GeolocationRegistrar::class)->forgetCachedGeolocations();
        };

        static::saved($forgerCache);
        static::deleted($forgerCache);
    }
}
