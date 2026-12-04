<?php

namespace EQ\Laravel\Geolocation\Traits;

use EQ\Laravel\Geolocation\GeolocationRegistrar;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasGeolocations
{

    public static function bootHasGeolocations()
    {
        static::deleting(function ($model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->geolocations()->detach();
        });
    }

    public function geolocations(): BelongsToMany
    {
        return $this->morphToMany(
            config('geolocation.models.geolocation'),
            'model',
            config('geolocation.table_names.model_has_geolocations'),
            config('geolocation.column_names.model_morph_key'),
            app(GeolocationRegistrar::class)->pivotGeolocation,
        );
    }
}
