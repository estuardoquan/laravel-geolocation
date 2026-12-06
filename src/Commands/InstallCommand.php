<?php

namespace EQ\Laravel\Geolocation\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'geolocation:install
                            {--uuid : Add HasUuids to the published models and use UUID keys in the published migration}';

    protected $description = 'Publish the geolocation config, migration and models';

    public function handle(): int
    {
        foreach (['geolocation-config', 'geolocation-migrations', 'geolocation-models'] as $tag) {
            if ($this->call('vendor:publish', ['--tag' => $tag]) !== self::SUCCESS) {
                $this->components->error("vendor:publish --tag={$tag} failed.");

                return self::FAILURE;
            }
        }

        $config = config_path('geolocation.php');

        if (! file_exists($config)) {
            $this->components->error('config/geolocation.php was not found.');

            return self::FAILURE;
        }

        $this->replaceInFile('\EQ\Laravel\Geolocation\Models\Address::class', '\App\Models\Address::class', $config);
        $this->replaceInFile('\EQ\Laravel\Geolocation\Models\Map::class', '\App\Models\Map::class', $config);

        if ($this->option('uuid') && ! $this->configureUuid()) {
            return self::FAILURE;
        }

        $this->components->info('Geolocation installed.');

        return self::SUCCESS;
    }

    /**
     * UUID keys in the published migration and HasUuids on the published
     * models that still extend the package models.
     */
    protected function configureUuid(): bool
    {
        $migrations = glob(database_path('migrations/*_create_addresses_tables.php'));

        if (empty($migrations)) {
            $this->components->error('The published migration was not found.');

            return false;
        }

        foreach ($migrations as $migration) {
            $this->replaceInFile("\$table->bigIncrements('id'); // map id", "\$table->uuid('id')->primary(); // map id", $migration);
            $this->replaceInFile("\$table->bigIncrements('id'); // address id", "\$table->uuid('id')->primary(); // address id", $migration);
            $this->replaceInFile("\$table->unsignedBigInteger('map_id')", "\$table->uuid('map_id')", $migration);
            $this->replaceInFile('$table->unsignedBigInteger($pivotAddress);', '$table->uuid($pivotAddress);', $migration);
            $this->replaceInFile("\$table->unsignedBigInteger(\$columnNames['model_morph_key']);", "\$table->uuid(\$columnNames['model_morph_key']);", $migration);
        }

        $this->addHasUuids(app_path('Models/Address.php'), 'GeolocationAddress');
        $this->addHasUuids(app_path('Models/Map.php'), 'GeolocationMap');

        return true;
    }

    /**
     * Add HasUuids to a published model that extends the package model; any other file is ignored.
     */
    protected function addHasUuids(string $path, string $parent): void
    {
        if (! file_exists($path)) {
            return;
        }

        $model = file_get_contents($path);

        if (! str_contains($model, "extends {$parent}\n{\n") || str_contains($model, 'use HasUuids;')) {
            return;
        }

        $import = "use Illuminate\\Database\\Eloquent\\Attributes\\UseFactory;\n";
        $hasUuids = "use Illuminate\\Database\\Eloquent\\Concerns\\HasUuids;\n";

        $model = str_contains($model, $import)
            ? str_replace($import, $import . $hasUuids, $model)
            : str_replace("namespace App\\Models;\n", "namespace App\\Models;\n\n" . $hasUuids, $model);

        $model = str_replace("extends {$parent}\n{\n", "extends {$parent}\n{\n    use HasUuids;\n", $model);

        file_put_contents($path, $model);
    }

    protected function replaceInFile(string $search, string $replace, string $path): void
    {
        file_put_contents($path, str_replace($search, $replace, file_get_contents($path)));
    }
}
