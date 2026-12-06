<?php

namespace App\Models;

use EQ\Laravel\Geolocation\Database\Factories\MapFactory;
use EQ\Laravel\Geolocation\Models\Map as GeolocationMap;
use Illuminate\Database\Eloquent\Attributes\UseFactory;

#[UseFactory(MapFactory::class)]
class Map extends GeolocationMap
{
}
