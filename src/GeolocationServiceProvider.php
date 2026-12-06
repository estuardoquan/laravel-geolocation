<?php

namespace EQ\Laravel\Geolocation;

use EQ\Laravel\Geolocation\Commands\InstallCommand;
use EQ\Laravel\Geolocation\Contracts\Address as AddressContract;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;

class GeolocationServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/geolocation.php',
            'geolocation'
        );
    }

    public function boot()
    {
        $this->offerPublishing();

        $this->registerCommands();

        $this->registerModelBindings();

        $this->app->singleton(MapRegistrar::class);

        // Load routes, migrations, or other resources if needed
        // $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        // $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function offerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        if (! function_exists('config_path')) {
            // function not available and 'publish' not relevant in Lumen
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/geolocation.php' => config_path('geolocation.php'),
        ], 'geolocation-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/create_addresses_tables.php' => $this->getMigrationFileName('create_addresses_tables.php'),
        ], 'geolocation-migrations');

        $this->publishes([
            __DIR__ . '/../stubs/models/app/Models/Address.php' => app_path('Models/Address.php'),
            __DIR__ . '/../stubs/models/app/Models/Map.php' => app_path('Models/Map.php'),
        ], 'geolocation-models');

        $this->publishes([
            __DIR__ . '/../stubs/addresses/resources/js' => resource_path('js'),
        ], 'geolocation-addresses');
    }

    protected function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            InstallCommand::class,
        ]);
    }

    protected function registerModelBindings(): void
    {
        $this->app->bind(
            AddressContract::class,
            fn($app) => $app->make($app->config['geolocation.models.address'])
        );
    }

    /**
     * Returns existing migration file if found, else uses the current timestamp.
     */
    protected function getMigrationFileName(string $migrationFileName): string
    {
        $timestamp = date('Y_m_d_His');

        $filesystem = $this->app->make(Filesystem::class);

        return Collection::make([$this->app->databasePath() . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR])
            ->flatMap(fn($path) => $filesystem->glob($path . '*_' . $migrationFileName))
            ->push($this->app->databasePath() . "/migrations/{$timestamp}_{$migrationFileName}")
            ->first();
    }
}
