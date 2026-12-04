<?php

namespace EQ\Laravel\Geolocation\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use EQ\Laravel\Geolocation\Contracts\Geolocation;
use EQ\Laravel\Geolocation\Exceptions\GeolocationDoesNotExist;
use EQ\Laravel\Geolocation\GeolocationRegistrar;
use EQ\Laravel\Geolocation\Tests\TestModels\User;

class CacheTest extends TestCase
{
    protected $cache_init_count = 0;

    protected $cache_load_count = 0;

    protected $cache_run_count = 1; // Geolocations lookup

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

        $this->registrar = app(GeolocationRegistrar::class);

        $this->registrar->forgetCachedGeolocations();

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
    public function it_can_cache_the_geolocations()
    {
        $this->resetQueryCount();

        $this->registrar->getGeolocations();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function it_flushes_the_cache_when_creating_a_geolocation()
    {
        app(Geolocation::class)->create($this->attr);

        $this->resetQueryCount();

        $this->registrar->getGeolocations();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function it_flushes_the_cache_when_updating_a_geolocation()
    {
        $geolocation = app(Geolocation::class)->create($this->attr);

        $geolocation->line_1 = 'other line_1';

        $geolocation->save();

        $this->resetQueryCount();

        $this->registrar->getGeolocations();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function removing_a_geolocation_from_a_model_should_not_flush_the_cache()
    {
        $this->testModel->geolocations()->attach($this->testUserGeolocation);

        $this->registrar->getGeolocations();

        $this->testModel->geolocations()->detach();

        $this->resetQueryCount();

        $this->registrar->getGeolocations();

        $this->assertQueryCount(0);
    }

    /** @test */
    #[Test]
    public function it_flushes_the_cache_when_updating_a_geolocation_owner()
    {
        $testUserTwo = User::create(['email' => 'test@user2.com']);

        $this->testUserGeolocation->owner()->dissociate($this->testUser);

        $this->registrar->getGeolocations();

        $this->testUserGeolocation->owner()->associate($testUserTwo);

        $this->testUserGeolocation->save();

        $this->resetQueryCount();

        $this->registrar->getGeolocations();

        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }

    /** @test */
    #[Test]
    public function some_other_test()
    {
        $testUserTwo = User::create(['email' => 'test@user2.com']);

        $a = $this->attr;

        $attr = array_splice($a, 0, count($a) - 2);

        $testUserTwo->geolocations()->create($attr);

        $this->resetQueryCount();

        $this->registrar->forgetCachedGeolocations();

        // $this->registrar->getGeolocations([
        //     'model_type' => User::class,
        //     config('geolocation.column_names.owner_morph_key') => $this->testUser->id,
        // ]);

        // $this->registrar->getGeolocations([
        //     'model_type' => User::class,
        //     config('geolocation.column_names.owner_morph_key') => $testUserTwo->id,
        // ]);

        $this->testUser->geolocations;


        $this->assertQueryCount($this->cache_init_count + $this->cache_load_count + $this->cache_run_count);
    }
}
