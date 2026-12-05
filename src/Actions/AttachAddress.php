<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;
use EQ\Laravel\Geolocation\Traits\HasAddresses;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class AttachAddress
{
    /**
     * Attach an address to an owner through model_has_addresses.
     *
     * @throws InvalidArgumentException when the owner does not use HasAddresses.
     */
    public function handle(Model $owner, Address $address): void
    {
        if (! in_array(HasAddresses::class, class_uses_recursive($owner), true)) {
            throw new InvalidArgumentException(sprintf('%s does not use %s.', $owner::class, HasAddresses::class));
        }

        $owner->addresses()->attach($address);
    }
}
