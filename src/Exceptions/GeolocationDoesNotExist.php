<?php

namespace EQ\Laravel\Geolocation\Exceptions;

use InvalidArgumentException;

class GeolocationDoesNotExist extends InvalidArgumentException
{
    /**
     * @param  int|string  $id
     * @return static
     */
    public static function withId($id)
    {
        return new static(__('There is no [geolocation] with ID `:id`.', [
            'id' => $id,
        ]));
    }
}
