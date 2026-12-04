<?php

namespace EQ\Laravel\Geolocation\Tests\TestModels;

use EQ\Laravel\Geolocation\Traits\OwnsGeolocations;

class User extends UserWithoutOwnsGeolocations
{
    use OwnsGeolocations;
}
