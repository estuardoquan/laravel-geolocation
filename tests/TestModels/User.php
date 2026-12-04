<?php

namespace EQ\Laravel\Geolocation\Tests\TestModels;

use EQ\Laravel\Geolocation\Traits\OwnsAddresses;

class User extends UserWithoutOwnsAddresses
{
    use OwnsAddresses;
}
