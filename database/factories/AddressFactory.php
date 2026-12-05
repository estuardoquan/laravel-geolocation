<?php

namespace EQ\Laravel\Geolocation\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Illuminate\Database\Eloquent\Model>
 */
class AddressFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    public function modelName(): string
    {
        return config('geolocation.models.address');
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'city' => fake()->city(),
            'country' => fake()->country(),
            'line_1' => fake()->streetAddress(),
            'map_id' => fn () => config('geolocation.models.map')::findOrCreateByPlaceId(
                fake()->unique()->regexify('ChIJ[A-Za-z0-9_-]{23}')
            )->getKey(),
            'state' => fake()->state(),
        ];
    }

    /**
     * Indicate that model has line_2
     */
    public function line_2(): static
    {
        return $this->state(fn(array $attributes) => [
            'line_2' => fake()->secondaryAddress(),
        ]);
    }

    /**
     * Indicate that model has zipcode
     */
    public function zipcode(): static
    {
        return $this->state(fn(array $attributes) => [
            'zipcode' => fake()->postcode(),
        ]);
    }
}
