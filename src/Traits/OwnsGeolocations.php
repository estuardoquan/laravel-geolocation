<?php

namespace EQ\Laravel\Geolocation\Traits;

use EQ\Laravel\Geolocation\GeolocationRegistrar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait OwnsGeolocations
{
    public function geolocations(): MorphMany
    {
        $relation = $this->morphMany(
            config('geolocation.models.geolocation'),
            'model',
            'model_type',
            config('geolocation.column_names.owner_morph_key'),
        );

        return $relation;
    }

    public function getGeolocationsAttribute()
    {
        $model = $this->geolocations()->getModel();


        return $model::getGeolocations([
            'model_type' => static::class,
            config('geolocation.column_names.owner_morph_key') => $this->getKey(),
        ]);
    }
}
