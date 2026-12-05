<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;
// use EQ\Laravel\Geolocation\Traits\HasAddresses;
use Illuminate\Database\Eloquent\Model;
// use InvalidArgumentException;

class AttachAddress
{
    /**
     * Attach an address to an owner through model_has_addresses.
     *
     * @maybe throws InvalidArgumentException when the owner does not use HasAddresses.
     */
    public function handle(Model $model, Address $address): void
    {
        // if (! in_array(HasAddresses::class, class_uses_recursive($model), true)) {
        //     throw new InvalidArgumentException(sprintf('%s does not use %s.', $model::class, HasAddresses::class));
        // }

        $model->addresses()->attach($address);
    }
}
