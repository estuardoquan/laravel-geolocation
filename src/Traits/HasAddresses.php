<?php

namespace EQ\Laravel\Geolocation\Traits;

use EQ\Laravel\Geolocation\AddressRegistrar;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasAddresses
{

    public static function bootHasAddresses()
    {
        static::deleting(function ($model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->addresses()->detach();
        });
    }

    public function addresses(): BelongsToMany
    {
        return $this->morphToMany(
            config('geolocation.models.address'),
            'model',
            config('geolocation.table_names.model_has_addresses'),
            config('geolocation.column_names.model_morph_key'),
            app(AddressRegistrar::class)->pivotAddress,
        );
    }
}
