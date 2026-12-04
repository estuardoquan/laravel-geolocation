<?php

namespace EQ\Laravel\Geolocation\Tests;

use PHPUnit\Framework\Attributes\Test;
use EQ\Laravel\Geolocation\Contracts\Address;
use EQ\Laravel\Geolocation\Exceptions\AddressAlreadyExists;
use EQ\Laravel\Geolocation\Tests\TestModels\User;

class AddressTest extends TestCase
{
    /** @test */
    #[Test]
    public function it_get_owner_model_using_with()
    {
        $address = app(Address::class)::with('owner')
            ->where(config('geolocation.column_names.owner_morph_key'), $this->testUser->id)
            ->where('model_type', User::class)
            ->first();

        $this->assertEquals($address->getKey(), $this->testUser->getKey());
        $this->assertEquals($address->owner->id, $this->testUser->id);
    }

    /** @test */
    #[Test]
    public function it_throws_an_exception_when_the_permission_already_exists()
    {
        $this->expectException(AddressAlreadyExists::class);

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

        app(Address::class)->create($attributes);
        app(Address::class)->create($attributes);
    }

    /** @test */
    #[Test]
    public function it_is_retrievable_by_id()
    {
        $permission_by_id = app(Address::class)->findById($this->testUserAddress->id);

        $this->assertEquals($this->testUserAddress->id, $permission_by_id->id);
    }

    /** @test */
    #[Test]
    public function it_can_delete_hydrated_addresses()
    {
        $this->reloadAddresses();

        $address = app(Address::class)->findById($this->testUserAddress->id);

        $address->delete();

        $this->assertCount(
            0,
            app(Address::class)
                ->where(
                    $this->testUserAddress->getKeyName(),
                    $this->testUserAddress->getKey()
                )->get()
        );
    }
}
