<?php

namespace EQ\Laravel\Geolocation\Exceptions;

use InvalidArgumentException;

class GeolocationAlreadyExists extends InvalidArgumentException
{
    public static function create(string $place_id, string $model_type, string $model_id)
    {
        $t = explode('\\', $model_type);

        return new static(__('A geolocation with place id `:place_id` for model `:model_type` with id `:model_id` already exists.', [
            'place_id' => $place_id,
            'model_type' => array_pop($t),
            'model_id' => $model_id,
        ]));
    }
}
