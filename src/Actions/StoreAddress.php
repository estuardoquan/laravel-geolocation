<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;
use Illuminate\Support\Arr;

class StoreAddress
{
    /**
     * Save a new address
     *
     * @param  array<string>  $attributes
     *
     * @throws \InvalidArgumentException when the owner does not use HasAddresses.
     */
    public function handle(array $attributes): Address
    {
        $addressClass = config('geolocation.models.address');

        return (new $addressClass)->getConnection()->transaction(function () use ($attributes, $addressClass) {
            $map = config('geolocation.models.map')::findOrCreateByPlaceId($attributes['place_id']);

            $address = new $addressClass(Arr::except($attributes, 'place_id'));

            $address->map()->associate($map);

            $address->save();

            return $address;
        });
    }
}
