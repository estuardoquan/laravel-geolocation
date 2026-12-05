<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Contracts\Address;

class DeleteAddress
{
    /**
     * Delete an address for every model; its model_has_addresses rows are
     * removed by the database (cascade on delete).
     */
    public function handle(Address $address): void
    {
        $address->delete();
    }
}
