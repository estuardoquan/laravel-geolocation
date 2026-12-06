<?php

namespace EQ\Laravel\Geolocation\Models;

use EQ\Laravel\Geolocation\Database\Factories\MapFactory;
use EQ\Laravel\Geolocation\MapRegistrar;
use EQ\Laravel\Geolocation\Traits\RefreshesMapCache;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Google place: place_id is Google's ID, place_hash its sha256 (unique).
 *
 * @property int $id
 * @property string $place_id
 * @property string $place_hash
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
#[UseFactory(MapFactory::class)]
class Map extends Model
{
    use HasFactory, RefreshesMapCache;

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
     * Get the current cached maps.
     */
    protected static function getMaps(array $params = [], bool $onlyOne = false): Collection
    {
        return app(MapRegistrar::class)->getMaps($params, $onlyOne);
    }

    protected static function getMap(array $params = []): ?Map
    {
        return static::getMaps($params, true)->first();
    }

    /**
     * Find the map for a Google place ID in the cached maps, or create it.
     */
    public static function findOrCreateByPlaceId(string $placeId): static
    {
        $placeHash = static::hashPlaceId($placeId);

        return static::getMap(['place_hash' => $placeHash])
            ?? static::query()->firstOrCreate(
                ['place_hash' => $placeHash],
                ['place_id' => $placeId],
            );
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(config('geolocation.models.address'), 'map_id');
    }
}
