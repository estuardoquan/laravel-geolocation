<?php

namespace EQ\Laravel\Geolocation\Exceptions;

use InvalidArgumentException;

class AddressDoesNotExist extends InvalidArgumentException
{
    /**
     * @param  int|string  $id
     * @return static
     */
    public static function withId($id)
    {
        return new static(__('There is no [address] with ID `:id`.', [
            'id' => $id,
        ]));
    }
}
