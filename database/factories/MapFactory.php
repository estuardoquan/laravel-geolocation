<?php

namespace EQ\Laravel\Geolocation\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Illuminate\Database\Eloquent\Model>
 */
class MapFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    public function modelName(): string
    {
        return config('geolocation.models.map');
    }

    /**
     * Define the model's default state; place_hash is set on saving.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'place_id' => fake()->unique()->regexify('ChIJ[A-Za-z0-9_-]{23}'),
        ];
    }
}
