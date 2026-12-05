<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;
use EQ\Laravel\Geolocation\Exceptions\AddressAlreadyExists;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class StoreAddress
{
    /**
     * Save a new address for the owner.
     *
     * @param  array<string, mixed>  $attributes  Validated AddressStoreRequest data.
     *
     * @throws ValidationException When the owner already has an address with this place_id.
     */
    public function handle(Model $owner, array $attributes): Address
    {
        $address = new (config('geolocation.models.address'))($attributes);

        $address->owner()->associate($owner);

        try {
            $address->save();
        } catch (AddressAlreadyExists|UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'place_id' => 'This address is already saved.',
            ]);
        }

        return $address;
    }
}
