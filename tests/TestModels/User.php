<?php

namespace EQ\LaravelGeolocation\Tests\TestModels;

use EQ\LaravelGeolocation\Traits\OwnsGeolocations;

class User extends UserWithoutOwnsGeolocations
{
    use OwnsGeolocations;
}
