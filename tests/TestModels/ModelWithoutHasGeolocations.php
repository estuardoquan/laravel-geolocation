<?php

namespace EQ\LaravelGeolocation\Tests\TestModels;

use Illuminate\Database\Eloquent\Model;

class ModelWithoutHasGeolocations extends Model
{
    protected $fillable = ['data'];

    public $timestamps = false;

    protected $table = 'test_models';
}
