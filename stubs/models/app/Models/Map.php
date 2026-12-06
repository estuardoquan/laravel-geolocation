<?php

namespace App\Models;

use EQ\Laravel\Geolocation\Database\Factories\MapFactory;
use EQ\Laravel\Geolocation\Models\Map as GeolocationMap;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

#[UseFactory(MapFactory::class)]
class Map extends GeolocationMap
{
    use HasUuids;
}
