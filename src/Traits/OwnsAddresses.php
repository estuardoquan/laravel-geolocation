<?php

namespace EQ\Laravel\Geolocation\Traits;

use EQ\Laravel\Geolocation\AddressRegistrar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait OwnsAddresses
{
    public function addresses(): MorphMany
    {
        $relation = $this->morphMany(
            config('geolocation.models.address'),
            'model',
            'model_type',
            config('geolocation.column_names.owner_morph_key'),
        );

        return $relation;
    }

    public function getAddressesAttribute()
    {
        $model = $this->addresses()->getModel();


        return $model::getAddresses([
            'model_type' => static::class,
            config('geolocation.column_names.owner_morph_key') => $this->getKey(),
        ]);
    }
}
