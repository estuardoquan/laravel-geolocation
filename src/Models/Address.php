<?php

namespace EQ\Laravel\Geolocation\Models;

use EQ\Laravel\Geolocation\Contracts\Address as AddressContract;
use EQ\Laravel\Geolocation\Exceptions\AddressAlreadyExists;
use EQ\Laravel\Geolocation\Exceptions\AddressDoesNotExist;
use EQ\Laravel\Geolocation\AddressRegistrar;
use EQ\Laravel\Geolocation\Database\Factories\AddressFactory;
use EQ\Laravel\Geolocation\Traits\RefreshesAddressCache;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[UseFactory(AddressFactory::class)]
class Address extends Model implements AddressContract
{
    use HasFactory, RefreshesAddressCache;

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

            $address = static::getAddress([
                'place_id' => $model->place_id,
                'model_type' => $model->model_type,
                $k => $model->{$k},
            ]);

            if ($address && $model->id !== $address->id) {
                throw AddressAlreadyExists::create(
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

        $this->table = config('geolocation.table_names.addresses') ?: parent::getTable();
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
     * Get the current cached addresses.
     */
    protected static function getAddresses(array $params = [], bool $onlyOne = false): Collection
    {
        return app(AddressRegistrar::class)
            ->setAddressClass(static::class)
            ->getAddresses($params, $onlyOne);
    }

    protected static function getAddress(array $params = []): ?AddressContract
    {
        return static::getAddresses($params, true)->first();
    }

    /**
     * Find an address by its id.
     *
     * @return AddressContract|Address
     *
     * @throws AddressDoesNotExist
     */
    public static function findById(int|string $id): AddressContract
    {
        $address = static::getAddress([
            (new static)->getKeyName() => $id,
        ]);

        if (!$address) {
            throw AddressDoesNotExist::withId($id);
        }

        return $address;
    }
}
