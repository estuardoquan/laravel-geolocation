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
        // if (! in_array(HasAddresses::class, class_uses_recursive($owner), true)) {
        //     throw new InvalidArgumentException(get_class($owner) . ' does not use ' . HasAddresses::class);
        // }

        $addressClass = config('geolocation.models.address');

        return (new $addressClass)->getConnection()->transaction(function () use ($owner, $attributes, $addressClass) {
            $map = config('geolocation.models.map')::findOrCreateByPlaceId($attributes['place_id']);

            $address = new $addressClass(Arr::except($attributes, 'place_id'));
            $address->map()->associate($map);
            $address->save();

            $owner->addresses()->attach($address);

            return $address;
        });
    }
}
