<?php

namespace EQ\Laravel\Geolocation\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use EQ\Laravel\Geolocation\Contracts\Address;
use EQ\Laravel\Geolocation\Exceptions\AddressDoesNotExist;
use EQ\Laravel\Geolocation\AddressRegistrar;
use EQ\Laravel\Geolocation\Tests\TestModels\User;

class CacheTest extends TestCase
{
    protected $cache_init_count = 0;

    protected $cache_load_count = 0;

    protected $cache_run_count = 1; // Addresses lookup

    protected array $attr;

    protected $registrar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->attr  = [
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

        $this->registrar = app(AddressRegistrar::class);

        $this->registrar->forgetCachedAddresses();

        DB::connection()->enableQueryLog();

        $cacheStore = $this->registrar->getCacheStore();

        switch (true) {
            case $cacheStore instanceof \Illuminate\Cache\DatabaseStore:
                $this->cache_init_count = 1;
                $this->cache_load_count = 1;
                // no break
            default:
        }
    }

    protected function assertQueryCount(int $expected)
    {
        $this->assertCount($expected, DB::getQueryLog());
    }

    protected function resetQueryCount()
    {
        DB::flushQueryLog();
    }

    /** @test */
    #[Test]
    public function it_can_cache_the_addresses()
    {
        $this->resetQueryCount();

        $this->registrar->getAddresses();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function it_flushes_the_cache_when_creating_an_address()
    {
        app(Address::class)->create($this->attr);

        $this->resetQueryCount();

        $this->registrar->getAddresses();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function it_flushes_the_cache_when_updating_an_address()
    {
        $address = app(Address::class)->create($this->attr);

        $address->line_1 = 'other line_1';

        $address->save();

        $this->resetQueryCount();

        $this->registrar->getAddresses();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function removing_an_address_from_a_model_should_not_flush_the_cache()
    {
        $this->testModel->addresses()->attach($this->testUserAddress);

        $this->registrar->getAddresses();

        $this->testModel->addresses()->detach();

        $this->resetQueryCount();

        $this->registrar->getAddresses();

        $this->assertQueryCount(0);
    }

    /** @test */
    #[Test]
    public function it_flushes_the_cache_when_updating_an_address_owner()
    {
        $testUserTwo = User::create(['email' => 'test@user2.com']);

        $this->testUserAddress->owner()->dissociate($this->testUser);

        $this->registrar->getAddresses();

        $this->testUserAddress->owner()->associate($testUserTwo);

        $this->testUserAddress->save();

        $this->resetQueryCount();

        $this->registrar->getAddresses();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function some_other_test()
    {
        $testUserTwo = User::create(['email' => 'test@user2.com']);

        $a = $this->attr;

        $attr = array_splice($a, 0, count($a) - 2);

        $testUserTwo->addresses()->create($attr);

        $this->resetQueryCount();

        $this->registrar->forgetCachedAddresses();

        // $this->registrar->getAddresses([
        //     'model_type' => User::class,
        //     config('geolocation.column_names.owner_morph_key') => $this->testUser->id,
        // ]);

        // $this->registrar->getAddresses([
        //     'model_type' => User::class,
        //     config('geolocation.column_names.owner_morph_key') => $testUserTwo->id,
        // ]);

        $this->testUser->addresses;


        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }
}
