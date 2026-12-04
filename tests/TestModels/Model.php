<?php

namespace EQ\Laravel\Geolocation\Tests\TestModels;

use EQ\Laravel\Geolocation\Traits\HasGeolocations;

class Model extends ModelWithoutHasGeolocations
{
    use HasGeolocations;
}
