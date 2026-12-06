<?php

namespace EQ\Laravel\Geolocation\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class InstallCommand extends Command
{
    protected $signature = 'geolocation:install
                            {--uuid : Copy the model stubs to app/Models (HasUuids) and use UUID keys in the published migration}';

    protected $description = 'Publish the geolocation config and migration';

    public function handle(): int
    {
        foreach (['geolocation-config', 'geolocation-migrations'] as $tag) {
            if ($this->call('vendor:publish', ['--tag' => $tag]) !== self::SUCCESS) {
                $this->components->error("vendor:publish --tag={$tag} failed.");

                return self::FAILURE;
            }
        }

        if ($this->option('uuid') && ! $this->configureUuid()) {
            return self::FAILURE;
        }

        $this->components->info('Geolocation installed.');

        return self::SUCCESS;
    }

    /**
     * UUID keys in the published migration, the model stubs in app/Models and
     * the published config pointed at them.
     */
    protected function configureUuid(): bool
    {
        $migrations = glob(database_path('migrations/*_create_addresses_tables.php'));
        $config = config_path('geolocation.php');

        if (empty($migrations) || ! file_exists($config)) {
            $this->components->error('The published migration or config/geolocation.php was not found.');

            return false;
        }

        foreach ($migrations as $migration) {
            $this->replaceInFile("\$table->bigIncrements('id'); // map id", "\$table->uuid('id')->primary(); // map id", $migration);
            $this->replaceInFile("\$table->bigIncrements('id'); // address id", "\$table->uuid('id')->primary(); // address id", $migration);
            $this->replaceInFile("\$table->unsignedBigInteger('map_id')", "\$table->uuid('map_id')", $migration);
            $this->replaceInFile('$table->unsignedBigInteger($pivotAddress);', '$table->uuid($pivotAddress);', $migration);
            $this->replaceInFile("\$table->unsignedBigInteger(\$columnNames['model_morph_key']);", "\$table->uuid(\$columnNames['model_morph_key']);", $migration);
        }

        $this->copyModelStubs();

        $this->replaceInFile('\EQ\Laravel\Geolocation\Models\Address::class', '\App\Models\Address::class', $config);
        $this->replaceInFile('\EQ\Laravel\Geolocation\Models\Map::class', '\App\Models\Map::class', $config);

        return true;
    }

    /**
     * Copy stubs/models to the same paths in the application; existing files are skipped.
     */
    protected function copyModelStubs(): void
    {
        $filesystem = new Filesystem;
        $stubs = realpath(__DIR__ . '/../../stubs/models');

        foreach ($filesystem->allFiles($stubs) as $file) {
            $relative = $file->getRelativePathname();
            $target = base_path($relative);

            if ($filesystem->exists($target)) {
                $this->components->warn("{$relative} already exists; skipped.");

                continue;
            }

            $filesystem->ensureDirectoryExists(dirname($target));

            $filesystem->copy($file->getPathname(), $target);
        }
    }

    protected function replaceInFile(string $search, string $replace, string $path): void
    {
        file_put_contents($path, str_replace($search, $replace, file_get_contents($path)));
    }
}
