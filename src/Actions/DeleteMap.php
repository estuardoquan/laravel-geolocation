<?php

namespace EQ\Laravel\Geolocation\Actions;

use EQ\Laravel\Geolocation\Models\Map;

class DeleteMap
{
    /**
     * Delete a map; map_id is set to null on its addresses by the database
     * (on delete set null) and the maps cache is cleared on deleted
     * (RefreshesMapCache).
     */
    public function handle(Map $map): void
    {
        $map->delete();
    }
}
