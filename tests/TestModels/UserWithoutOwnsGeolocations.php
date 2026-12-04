<?php

namespace EQ\Laravel\Geolocation\Tests\TestModels;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\Authorizable;

class UserWithoutOwnsGeolocations extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable,
        Authorizable;

    protected $fillable = ['email'];

    public $timestamps = false;

    protected $table = 'users';
}
