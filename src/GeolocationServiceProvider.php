<?php

namespace EQ\Laravel\Geolocation;

use EQ\Laravel\Geolocation\Contracts\Geolocation as GeolocationContract;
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

        $this->app->singleton(GeolocationRegistrar::class);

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
            __DIR__ . '/../database/migrations/create_geolocations_tables.php' => $this->getMigrationFileName('create_geolocations_tables.php'),
        ], 'geolocation-migrations');
    }

    protected function registerCommands(): void
    {
        // $this->commands([]);
        // 
        // if (! $this->app->runningInConsole()) {
        // return;
        // }
        // 
        // $this->commands([]);
    }

    protected function registerModelBindings(): void
    {
        $this->app->bind(
            GeolocationContract::class,
            fn($app) => $app->make($app->config['geolocation.models.geolocation'])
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
