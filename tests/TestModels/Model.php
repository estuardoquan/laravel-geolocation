<?php

namespace EQ\LaravelGeolocation\Tests\TestModels;

use EQ\LaravelGeolocation\Traits\HasGeolocations;

class Model extends ModelWithoutHasGeolocations
{
    use HasGeolocations;
}
