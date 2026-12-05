<?php

namespace EQ\Laravel\Geolocation\Models;

use Illuminate\Database\Eloquent\Relations\MorphPivot;

/**
 * A model_has_addresses row. When a row is deleted (detach, sync, or deletion of
 * the owning model through HasAddresses), the address is deleted if no other
 * model still has it.
 */
class AddressPivot extends MorphPivot
{
    protected static function booted(): void
    {
        static::deleted(function (AddressPivot $pivot) {
            $key = config('geolocation.column_names.address_pivot_key') ?: 'address_id';
            $addressId = $pivot->getAttribute($key);

            if (! $pivot->newQuery()->where($key, $addressId)->exists()) {
                config('geolocation.models.address')::query()->whereKey($addressId)->first()?->delete();
            }
        });
    }
}
