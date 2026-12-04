<?php

namespace EQ\Laravel\Geolocation\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int|string $id
 * @property string $city
 * @property string $country
 * @property float $latitude
 * @property float $longitude
 * @property string $line_1
 * @property string|null $line_2
 * @property string $place_id
 * @property string $state
 * @property string $zipcode
 *
 * @mixin \EQ\Laravel\Geolocation\Models\Address
 *
 * @phpstan-require-extends \EQ\Laravel\Geolocation\Models\Address
 */
interface Address
{
    public function owner(): MorphTo;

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
