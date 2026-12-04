<?php

namespace App\JsonApi\V1\Admins\Addresses;

use LaravelJsonApi\Eloquent\Contracts\Paginator;
use LaravelJsonApi\Eloquent\Fields\DateTime;
use LaravelJsonApi\Eloquent\Fields\ID;
use LaravelJsonApi\Eloquent\Fields\Number;
use LaravelJsonApi\Eloquent\Fields\Str;
use LaravelJsonApi\Eloquent\Filters\WhereIdIn;
use LaravelJsonApi\Eloquent\Pagination\PagePagination;
use LaravelJsonApi\Eloquent\Schema;

class AddressSchema extends Schema
{

    /**
     * The model the schema corresponds to: config('geolocation.models.address').
     *
     * @return string
     */
    public static function model(): string
    {
        return config('geolocation.models.address');
    }

    /**
     * Get the resource fields.
     *
     * @return array
     */
    public function fields(): array
    {
        return [
            ID::make('id'),

            Number::make('latitude'),
            Number::make('longitude'),

            Str::make('city'),
            Str::make('country'),
            Str::make('line_1'),
            Str::make('line_2'),
            Str::make('place_id'),
            Str::make('state'),
            Str::make('zipcode'),

            DateTime::make('created_at')->sortable()->readOnly(),
            DateTime::make('updated_at')->sortable()->readOnly(),
        ];
    }

    /**
     * Get the resource filters.
     *
     * @return array
     */
    public function filters(): array
    {
        return [
            WhereIdIn::make($this),
        ];
    }

    /**
     * Get the resource paginator.
     *
     * @return Paginator|null
     */
    public function pagination(): ?Paginator
    {
        return PagePagination::make();
    }
}
