<?php

namespace EQ\Laravel\Geolocation\Traits;

use EQ\Laravel\Geolocation\AddressRegistrar;

trait RefreshesAddressCache
{
    public static function bootRefreshesAddressCache()
    {
        $forgerCache = function () {
            return app(AddressRegistrar::class)->forgetCachedAddresses();
        };

        static::saved($forgerCache);
        static::deleted($forgerCache);
    }
}
