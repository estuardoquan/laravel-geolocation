<?php

namespace EQ\Laravel\Geolocation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Google place: place_id is Google's ID, place_hash its sha256 (unique).
 *
 * @property int $id
 * @property string $place_id
 * @property string $place_hash
 */
class Map extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'place_id',
        'place_hash',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->table = config('geolocation.table_names.maps') ?: parent::getTable();
    }

    protected static function booted(): void
    {
        static::saving(function (Map $map) {
            $map->place_hash = static::hashPlaceId($map->place_id);
        });
    }

    /**
     * The value stored in place_hash for a Google place ID.
     */
    public static function hashPlaceId(string $placeId): string
    {
        return hash('sha256', $placeId);
    }

    /**
     * Find the map for a Google place ID, or create it.
     */
    public static function findOrCreateByPlaceId(string $placeId): static
    {
        return static::query()->firstOrCreate(
            ['place_hash' => static::hashPlaceId($placeId)],
            ['place_id' => $placeId],
        );
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(config('geolocation.models.address'), 'map_id');
    }
}
