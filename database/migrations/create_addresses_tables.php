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
        $pivotAddress = $columnNames['address_pivot_key'] ?? 'address_id';

        throw_if(empty($tableNames), new Exception('Error: config/geolocation.php not loaded. Run [php artisan config:clear] and try again.'));


        Schema::create($tableNames['maps'], function (Blueprint $table) {
            $table->bigIncrements('id'); // map id

            $table->text('place_id'); // Google place ID, no maximum length
            $table->char('place_hash', 64)->unique(); // sha256 of place_id

            $table->timestamps();
        });

        Schema::create($tableNames['addresses'], function (Blueprint $table) use ($tableNames) {
            $table->bigIncrements('id'); // address id

            $table->unsignedBigInteger('map_id')->nullable();

            $table->string('city');
            $table->string('country');
            $table->string('line_1');
            $table->string('line_2')->nullable();
            $table->string('state');
            $table->string('zipcode')->nullable();

            $table->timestamps();

            $table->foreign('map_id')
                ->references('id') // map id
                ->on($tableNames['maps'])
                ->onDelete('set null');
        });

        Schema::create($tableNames['model_has_addresses'], function (Blueprint $table) use ($columnNames, $pivotAddress, $tableNames) {
            $table->unsignedBigInteger($pivotAddress);

            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);

            $table->foreign($pivotAddress)
                ->references('id') // address id
                ->on($tableNames['addresses'])
                ->onDelete('cascade');

            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_addresses_model_id_model_type_index');

            $table->primary(
                [$pivotAddress, $columnNames['model_morph_key'], 'model_type'],
                'model_has_addresses_address_model_type_primary'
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

        Schema::dropIfExists($tableNames['model_has_addresses']);
        Schema::dropIfExists($tableNames['addresses']);
        Schema::dropIfExists($tableNames['maps']);
    }
};
