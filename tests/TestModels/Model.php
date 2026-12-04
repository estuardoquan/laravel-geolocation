<?php

namespace EQ\Laravel\Geolocation\Tests\TestModels;

use EQ\Laravel\Geolocation\Traits\HasAddresses;

class Model extends ModelWithoutHasAddresses
{
    use HasAddresses;
}
