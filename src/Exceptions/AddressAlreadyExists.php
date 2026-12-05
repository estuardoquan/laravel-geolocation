<?php

namespace EQ\Laravel\Geolocation\Exceptions;

use InvalidArgumentException;

class AddressAlreadyExists extends InvalidArgumentException
{
    public static function create(string $place_id)
    {
        return new static(__('An address with place id `:place_id` already exists.', [
            'place_id' => $place_id,
        ]));
    }
}
