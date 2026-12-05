<?php

namespace EQ\Laravel\Geolocation\Action\Map;

use EQ\Laravel\Geolocation\Models\Map;
use Illuminate\Database\UniqueConstraintViolationException;

class Update
{
    /**
     * Replace the Google place ID of a map; place_hash is recomputed on saving
     * and the maps cache is cleared on saved (RefreshesMapCache).
     *
     * @throws UniqueConstraintViolationException when the place ID belongs to another map.
     */
    public function handle(Map $map, string $placeId): Map
    {
        return $map->getConnection()->transaction(function () use ($map, $placeId) {
            $map->update(['place_id' => $placeId]);

            return $map;
        });
    }
}*
