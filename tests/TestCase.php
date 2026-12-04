<?php

namespace EQ\Laravel\Geolocation\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use EQ\Laravel\Geolocation\Contracts\Address;
use EQ\Laravel\Geolocation\GeolocationServiceProvider;
// use EQ\Laravel\Geolocation\Exceptions\UnauthorizedException;
use EQ\Laravel\Geolocation\AddressRegistrar;
use EQ\Laravel\Geolocation\Tests\TestModels\User;
use EQ\Laravel\Geolocation\Tests\TestModels\Model as TestModel;

abstract class TestCase extends Orchestra
{
    protected User $testUser;

    protected TestModel $testModel;

    protected Address|Model $testUserAddress;

    protected bool $useCustomModels = false;

    protected static $migration;

    protected static $customMigration;

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$migration) {
            $this->prepareMigration();
        }

        // Note: this also flushes the cache from within the migration
        $this->setUpDatabase($this->app);

        $this->setUpBaseTestAddresses($this->app);

        // $this->setUpRoutes();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if (method_exists(AboutCommand::class, 'flushState')) {
            AboutCommand::flushState();
        }
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function getPackageProviders($app): array
    {
        return [GeolocationServiceProvider::class];
    }

    /**
     * Set up the environment.
     *
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function getEnvironmentSetUp($app)
    {
        Model::preventLazyLoading();

        $app['config']->set('geolocation.column_names.owner_morph_key', 'model_test_id');
        $app['config']->set('geolocation.column_names.model_morph_key', 'model_test_id');
        $app['config']->set('geolocation.column_names.address_pivot_key', 'address_test_id');

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        if ($this->useCustomModels) {
            $app['config']->set('locations.models.location', \EQ\Laravel\Geolocation\Tests\TestModels\Address::class);
        }

        $app['config']->set('cache.prefix', 'eq_geolocation_tests---');
        $app['config']->set('cache.default', getenv('CACHE_DRIVER') ?: 'array');

        // FOR MANUAL TESTING OF ALTERNATE CACHE STORES:
        // $app['config']->set('cache.default', 'array');
        // Laravel supports: array, database, file
        // requires extensions: memcached, redis, dynamodb, octane
    }

    /**
     * Set up the database.
     *
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function setUpDatabase($app)
    {
        $schema = $app['db']->connection()->getSchemaBuilder();

        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email');
            $table->softDeletes();
        });

        $schema->create('test_models', function (Blueprint $table) {
            $table->increments('id');
            $table->string('data');
            $table->softDeletes();
        });

        if (
            Cache::getStore() instanceof \Illuminate\Cache\DatabaseStore ||
            $app[AddressRegistrar::class]->getCacheStore() instanceof \Illuminate\Cache\DatabaseStore
        ) {
            $this->createCacheTable();
        }

        if (! $this->useCustomModels) {
            self::$migration->up();
        } else {
            self::$customMigration->up();

            $schema->table(config('geolocation.table_names.addresses'), function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        $this->testUser = User::create(['email' => 'test@user.com']);
        $this->testModel = TestModel::create(['data' => 'data']);
    }

    /**
     * Set up initial roles and permissions used in many tests
     *
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function setUpBaseTestAddresses($app): void
    {
        $this->testUserAddress =  $app[Address::class]->make([
            'city' => 'city',
            'country' => 'country',
            'latitude' => 0.1,
            'longitude' => 0.2,
            'line_1' => 'line_1',
            'line_2' => 'line_2',
            'state' => 'state',
            'zipcode' => 'zipcode',
            'place_id' => 'place_id',
            // 'model_type' => get_class($this->testUser),
            // config('geolocation.column_names.owner_morph_key') => $this->testUser->getKey(),
        ]);

        $this->testUserAddress->owner()->associate($this->testUser);

        $this->testUserAddress->save();
    }

    private function prepareMigration()
    {
        $migration = str_replace(
            [
                '(\'id\'); // address id',
                'references(\'id\') // address id',
                'bigIncrements',
                'unsignedBigInteger($pivotAddress)',
            ],
            [
                '(\'address_test_id\');',
                'references(\'address_test_id\')',
                'uuid',
                'uuid($pivotAddress)->nullable(false)',
            ],
            file_get_contents(__DIR__ . '/../database/migrations/create_addresses_tables.php')
        );

        file_put_contents(__DIR__ . '/CreateAddressCustomTables.php', $migration);

        self::$migration = require __DIR__ . '/../database/migrations/create_addresses_tables.php';

        self::$customMigration = require __DIR__ . '/CreateAddressCustomTables.php';
    }

    protected function reloadAddresses()
    {
        app(AddressRegistrar::class)->forgetCachedAddresses();
    }

    public function createCacheTable()
    {
        Schema::create('cache', function ($table) {
            $table->string('key')->unique();
            $table->text('value');
            $table->integer('expiration');
        });
    }

    /**
     * Create routes to test authentication with guards.
     */
    public function setUpRoutes(): void
    {
        Route::middleware('')->get('/', function (Request $request) {
            return [];
        });
    }

    // //// TEST HELPERS
    public function getLastRouteMiddlewareFromRouter($router)
    {
        return last($router->getRoutes()->get())->middleware();
    }

    public function getRouter()
    {
        return app('router');
    }

    public function getRouteResponse()
    {
        return function () {
            return (new Response)->setContent('<html></html>');
        };
    }

    protected function getLaravelVersion()
    {
        return (float) app()->version();
    }
}
