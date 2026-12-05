<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;
use Illuminate\Database\Eloquent\Model;

class StoreAddress
{
    /**
     * Save a new address for the owner.
     *
     * @param  array<string, mixed>  $attributes  Validated AddressStoreRequest data.
     */
    public function handle(Model $owner, array $attributes): Address
    {
        $address = new (config('geolocation.models.address'))($attributes);

        $address->owner()->associate($owner);

        $address->save();

        return $address;
    }
}
