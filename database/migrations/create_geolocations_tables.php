<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableNames = config('geolocation.table_names');
        $columnNames = config('geolocation.column_names');
        $pivotGeolocation = $columnNames['geolocation_pivot_key'] ?? 'geolocation_id';

        throw_if(empty($tableNames), new Exception('Error: config/geolocation.php not loaded. Run [php artisan config:clear] and try again.'));


        Schema::create($tableNames['geolocations'], function (Blueprint $table) use ($columnNames) {
            $table->bigIncrements('id'); // geolocation id

            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['owner_morph_key']);

            $table->decimal('latitude')->nullable();
            $table->decimal('longitude')->nullable();

            $table->string('city');
            $table->string('country');
            $table->string('line_1');
            $table->string('line_2')->nullable();
            $table->string('place_id');
            $table->string('state');
            $table->string('zipcode')->nullable();

            $table->timestamps();

            $table->index([$columnNames['owner_morph_key'], 'model_type'], 'locations_model_id_model_type_index');

            $table->unique(
                [$columnNames['owner_morph_key'], 'model_type', 'place_id'],
                'geolocations_owner_type_place_unique'
            );
        });

        Schema::create($tableNames['model_has_geolocations'], function (Blueprint $table) use ($columnNames, $pivotGeolocation, $tableNames) {
            $table->unsignedBigInteger($pivotGeolocation);

            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);

            $table->foreign($pivotGeolocation)
                ->references('id') // geolocation id
                ->on($tableNames['geolocations'])
                ->cascadeOnDelete();

            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_geolocations_model_id_model_type_index');

            $table->primary(
                [$pivotGeolocation, $columnNames['model_morph_key'], 'model_type'],
                'model_has_geolocations_geolocation_model_type_primary'
            );
        });

        $store = config('geolocation.cache.store') != 'default'
            ? config('geolocation.cache.store')
            : null;

        app('cache')->store($store)->forget(config('geolocation.cache.key'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('geolocation.table_names');

        if (empty($tableNames)) {
            throw new \Exception('Error: config/geolocation.php not found and defaults could not be merged. Please publish the package configuration before proceeding, or drop the tables manually.');
        }

        Schema::dropIfExists($tableNames['model_has_geolocations']);
        Schema::dropIfExists($tableNames['geolocations']);
    }
};
