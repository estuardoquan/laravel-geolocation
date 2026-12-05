<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class StoreAddress
{
    /**
     * Save a new address for the owner.
     *
     * @param  array<string, mixed>  $attributes  Validated AddressStoreRequest data; place_id is Google's place ID.
     */
    public function handle(Model $owner, array $attributes): Address
    {
        $map = config('geolocation.models.map')::findOrCreateByPlaceId($attributes['place_id']);

        $address = new (config('geolocation.models.address'))(Arr::except($attributes, 'place_id'));

        $address->map()->associate($map);

        $address->owner()->associate($owner);

        $address->save();

        return $address;
    }
}
