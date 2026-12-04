<?php

namespace EQ\Laravel\Geolocation\Traits;

use EQ\Laravel\Geolocation\GeolocationRegistrar;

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
