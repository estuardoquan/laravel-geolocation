<?php

namespace EQ\Laravel\Geolocation\Models;

use EQ\Laravel\Geolocation\Contracts\Address as AddressContract;
use EQ\Laravel\Geolocation\Exceptions\AddressDoesNotExist;
use EQ\Laravel\Geolocation\Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(AddressFactory::class)]
class Address extends Model implements AddressContract
{
    use HasFactory;

    protected $guarded = [];

    protected $fillable = [
        'city',
        'country',
        'line_1',
        'line_2',
        'map_id',
        'state',
        'zipcode',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->guarded[] = $this->primaryKey;

        $this->table = config('geolocation.table_names.addresses') ?: parent::getTable();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return [];
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(config('geolocation.models.map'), 'map_id');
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
        $address = static::query()->find($id);

        if (!$address) {
            throw AddressDoesNotExist::withId($id);
        }

        return $address;
    }
}
