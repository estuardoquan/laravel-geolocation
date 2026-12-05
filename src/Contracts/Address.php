<?php

namespace EQ\Laravel\Geolocation\Contracts;

/**
 * @property int|string $id
 * @property string $city
 * @property string $country
 * @property string $line_1
 * @property string|null $line_2
 * @property int|null $map_id
 * @property string $state
 * @property string|null $zipcode
 *
 * @mixin \EQ\Laravel\Geolocation\Models\Address
 *
 * @phpstan-require-extends \EQ\Laravel\Geolocation\Models\Address
 */
interface Address
{
    /**
     * Find an address by its id.
     *
     */
    // public static function findById(int|string $id): self;

    /**
     * Find or Create an address by its name and guard name.
     */
    // public static function findOrCreate(array $attributes): self;
}
