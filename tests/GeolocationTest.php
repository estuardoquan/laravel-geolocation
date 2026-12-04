<?php

namespace EQ\LaravelGeolocation\Tests;

use PHPUnit\Framework\Attributes\Test;
use EQ\LaravelGeolocation\Contracts\Geolocation;
use EQ\LaravelGeolocation\Exceptions\GeolocationAlreadyExists;
use EQ\LaravelGeolocation\Tests\TestModels\User;

class GeolocationTest extends TestCase
{
    /** @test */
    #[Test]
    public function it_get_owner_model_using_with()
    {
        $geolocation = app(Geolocation::class)::with('owner')
            ->where(config('geolocation.column_names.owner_morph_key'), $this->testUser->id)
            ->where('model_type', User::class)
            ->first();

        $this->assertEquals($geolocation->getKey(), $this->testUser->getKey());
        $this->assertEquals($geolocation->owner->id, $this->testUser->id);
    }

    /** @test */
    #[Test]
    public function it_throws_an_exception_when_the_permission_already_exists()
    {
        $this->expectException(GeolocationAlreadyExists::class);

        $attributes = [
            'city' => '__city',
            'country' => '__country',
            'latitude' => 1.1,
            'longitude' => 1.2,
            'line_1' => '__line_1',
            'line_2' => '__-line_2',
            'state' => '__state',
            'zipcode' => '__zipcode',
            'place_id' => '__place_id',
            'model_type' => get_class($this->testUser),
            config('geolocation.column_names.owner_morph_key') => $this->testUser->getKey(),
        ];

        app(Geolocation::class)->create($attributes);
        app(Geolocation::class)->create($attributes);
    }

    /** @test */
    #[Test]
    public function it_is_retrievable_by_id()
    {
        $permission_by_id = app(Geolocation::class)->findById($this->testUserGeolocation->id);

        $this->assertEquals($this->testUserGeolocation->id, $permission_by_id->id);
    }

    /** @test */
    #[Test]
    public function it_can_delete_hydrated_geolocations()
    {
        $this->reloadGeolocations();

        $geolocation = app(Geolocation::class)->findById($this->testUserGeolocation->id);

        $geolocation->delete();

        $this->assertCount(
            0,
            app(Geolocation::class)
                ->where(
                    $this->testUserGeolocation->getKeyName(),
                    $this->testUserGeolocation->getKey()
                )->get()
        );
    }
}
