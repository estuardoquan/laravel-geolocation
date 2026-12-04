<?php

namespace EQ\Laravel\Geolocation\JsonApi\Proxies\Admin;

use Illuminate\Database\Eloquent\Model;
use LaravelJsonApi\Eloquent\Proxy;

class Address extends Proxy
{

    /**
     * Address constructor.
     *
     * @param Model|null $address
     */
    public function __construct(?Model $address)
    {
        parent::__construct($address ?: new (config('geolocation.models.address'))());
    }
}
