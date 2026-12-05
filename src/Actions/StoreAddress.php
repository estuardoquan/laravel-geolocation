<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class StoreAddress
{
    public function __construct(protected AttachAddress $attachAddress)
    {
    }

    /**
     * Save a new address and attach it to the owner. The map, the address and
     * the model_has_addresses row are written in one transaction.
     *
     * @param  array<string, mixed>  $attributes  Validated AddressStoreRequest data; place_id is Google's place ID.
     *
     * @throws \InvalidArgumentException when the owner does not use HasAddresses.
     */
    public function handle(Model $owner, array $attributes): Address
    {
        $addressClass = config('geolocation.models.address');

        return (new $addressClass)->getConnection()->transaction(function () use ($owner, $attributes, $addressClass) {
            $map = config('geolocation.models.map')::findOrCreateByPlaceId($attributes['place_id']);

            $address = new $addressClass(Arr::except($attributes, 'place_id'));

            $address->map()->associate($map);

            $address->save();

            $this->attachAddress->handle($owner, $address);

            return $address;
        });
    }
}
