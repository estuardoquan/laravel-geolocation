<?php

namespace EQ\Laravel\Geolocation\Traits;

use EQ\Laravel\Geolocation\MapRegistrar;

trait RefreshesMapCache
{
    public static function bootRefreshesMapCache()
    {
        $forgetCache = function () {
            return app(MapRegistrar::class)->forgetCachedMaps();
        };

        static::saved($forgetCache);
        static::deleted($forgetCache);
    }
}
