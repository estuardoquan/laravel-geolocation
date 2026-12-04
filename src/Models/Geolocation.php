<?php

namespace EQ\LaravelGeolocation\Models;

use EQ\LaravelGeolocation\Contracts\Geolocation as GeolocationContract;
use EQ\LaravelGeolocation\Exceptions\GeolocationAlreadyExists;
use EQ\LaravelGeolocation\Exceptions\GeolocationDoesNotExist;
use EQ\LaravelGeolocation\GeolocationRegistrar;
use EQ\LaravelGeolocation\Traits\RefreshesGeolocationCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Geolocation extends Model implements GeolocationContract
{
    use RefreshesGeolocationCache;

    protected $guarded = [];

    protected $fillable = [
        'city',
        'country',
        'latitude',
        'longitude',
        'line_1',
        'line_2',
        'place_id',
        'state',
        'zipcode',
        'model_type',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $k = config('geolocation.column_names.owner_morph_key');

            $geolocation = static::getGeolocation([
                'place_id' => $model->place_id,
                'model_type' => $model->model_type,
                $k => $model->{$k},
            ]);

            if ($geolocation && $model->id !== $geolocation->id) {
                throw GeolocationAlreadyExists::create(
                    $model->place_id,
                    $model->model_type,
                    $model->{$k},
                );

                return false;
            }
        });
    }

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->guarded[] = $this->primaryKey;

        $this->fillable[] = config('geolocation.column_names.owner_morph_key');

        $this->table = config('geolocation.table_names.geolocations') ?: parent::getTable();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo(
            null,
            'model_type',
            config('geolocation.column_names.owner_morph_key'),
            $this->getKeyName(),
        );
    }

    /**
     * Get the current cached geolocations.
     */
    protected static function getGeolocations(array $params = [], bool $onlyOne = false): Collection
    {
        return app(GeolocationRegistrar::class)
            ->setGeolocationClass(static::class)
            ->getGeolocations($params, $onlyOne);
    }

    protected static function getGeolocation(array $params = []): ?GeolocationContract
    {
        return static::getGeolocations($params, true)->first();
    }

    /**
     * Find a geolocation by its id.
     *
     * @return GeolocationContract|Geolocation
     *
     * @throws GeolocationDoesNotExist
     */
    public static function findById(int|string $id): GeolocationContract
    {
        $geolocation = static::getGeolocation([
            (new static)->getKeyName() => $id,
        ]);

        if (!$geolocation) {
            throw GeolocationDoesNotExist::withId($id);
        }

        return $geolocation;
    }
}
