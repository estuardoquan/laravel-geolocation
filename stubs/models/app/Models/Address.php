<?php

namespace App\Models;

use EQ\Laravel\Geolocation\Database\Factories\AddressFactory;
use EQ\Laravel\Geolocation\Models\Address as GeolocationAddress;
use Illuminate\Database\Eloquent\Attributes\UseFactory;

#[UseFactory(AddressFactory::class)]
class Address extends GeolocationAddress
{
}
