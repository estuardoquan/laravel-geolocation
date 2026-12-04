<?php

namespace EQ\Laravel\Geolocation;

use EQ\Laravel\Geolocation\Contracts\Geolocation;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Database\Eloquent\Collection;

class GeolocationRegistrar
{
    protected Repository $cache;

    protected CacheManager $cacheManager;

    protected string $geolocationClass;

    protected Collection|array|null $geolocations;

    public string $pivotGeolocation;

    public \DateInterval|int $cacheExpirationTime;

    public string $cacheKey;

    private array $alias = [];

    private array $except = [];

    /**
     * GeolocationRegistrar constructor.
     */
    public function __construct(CacheManager $cacheManager)
    {
        $this->geolocationClass = config('geolocation.models.geolocation');

        $this->cacheManager = $cacheManager;

        $this->initializeCache();
    }

    public function initializeCache(): void
    {
        $this->cacheExpirationTime = config('geolocation.cache.expiration_time')
            ?: \DateInterval::createFromDateString('24 hours');

        $this->cacheKey = config('geolocation.cache.key');

        $this->pivotGeolocation = config('geolocation.column_names.geolocation_pivot_key')
            ?: 'geolocation_id';

        $this->cache = $this->getCacheStoreFromConfig();
    }

    protected function getCacheStoreFromConfig(): Repository
    {
        // the 'default' fallback here is from the geolocation.php config file,
        // where 'default' means to use config(cache.default)
        $cacheDriver = config('geolocation.cache.store', 'default');

        // when 'default' is specified, no action is required since we already have the default instance
        if ($cacheDriver === 'default') {
            return $this->cacheManager->store();
        }

        // if an undefined cache store is specified, fallback to 'array' which is Laravel's closest equiv to 'none'
        if (! \array_key_exists($cacheDriver, config('cache.stores'))) {
            $cacheDriver = 'array';
        }

        return $this->cacheManager->store($cacheDriver);
    }

    /**
     * Flush the cache.
     */
    public function forgetCachedGeolocations(): bool
    {
        $this->clearGeolocationsCollection();

        return $this->cache->forget($this->cacheKey);
    }

    /**
     * Clear already-loaded geolocations collection.
     * This is only intended to be called by the GeolocationServiceProvider on boot,
     * so that long-running instances like Octane or Swoole don't keep old data in memory.
     */
    public function clearGeolocationsCollection(): void
    {
        $this->geolocations = null;
    }

    /**
     * Load locations from cache
     * And turns locations array into a \Illuminate\Database\Eloquent\Collection
     */
    private function loadGeolocations(): void
    {
        if ($this->geolocations ?? null) {
            return;
        }

        $this->geolocations = $this->cache->remember(
            $this->cacheKey,
            $this->cacheExpirationTime,
            fn() => $this->getSerializedGeolocationsForCache()
        );

        $this->alias = $this->geolocations['alias'];

        $this->geolocations = $this->getHydratedGeolocationsCollection();

        $this->alias = $this->except = [];
    }

    /**
     * Get the geolocations based on the passed params.
     */
    public function getGeolocations(array $params = [], bool $onlyOne = false): Collection
    {
        $this->loadGeolocations();

        $method = $onlyOne ? 'first' : 'filter';

        $geolocations = $this->geolocations->{$method}(
            static function ($geolocation) use ($params) {
                foreach ($params as $attr => $value) {
                    if ($geolocation->getAttribute($attr) != $value) {
                        return false;
                    }
                }

                return true;
            }
        );

        if ($onlyOne) {
            $geolocations = new Collection($geolocations ? [$geolocations] : []);
        }

        return $geolocations;
    }

    public function setGeolocationClass($geolocationClass)
    {
        $this->geolocationClass = $geolocationClass;

        config()->set('geolocation.models.geolocation', $geolocationClass);

        app()->bind(Geolocation::class, $geolocationClass);

        return $this;
    }

    public function getGeolocationClass(): string
    {
        return $this->geolocationClass;
    }

    public function getCacheRepository(): Repository
    {
        return $this->cache;
    }

    public function getCacheStore(): Store
    {
        return $this->cache->getStore();
    }

    protected function getGeolocation(): Collection
    {
        return $this->geolocationClass::select()->get();
    }

    /**
     * Changes array keys with alias
     */
    private function aliasedArray($model): array
    {
        return collect(is_array($model) ? $model : $model->getAttributes())
            ->except($this->except)
            ->keyBy(fn($v, $k) => $this->alias[$k] ?? $k)
            ->all();
    }

    /**
     * Array for cache alias
     */
    private function aliasModelFields($newKeys = []): void
    {
        $i = 0;
        $a = ! count($this->alias) ? range('a', 'm') : range('n', 'z');

        $k = (object) $newKeys;

        foreach (array_keys($k->getAttributes()) as $v) {
            if (! isset($this->alias[$v])) {
                $this->alias[$v] = $a[$i++] ?? $v;
            }
        }

        $this->alias = array_diff_key($this->alias, array_flip($this->except));
    }

    /*
     * Make the cache smaller using an array with only required fields
     */
    private function getSerializedGeolocationsForCache(): array
    {
        $this->except = config('geolocation.cache.column_names_except', [
            'created_at',
            'updated_at',
            'deleted_at'
        ]);

        $locations = $this->getGeolocation()
            ->map(function ($geolocation) {
                if (!$this->alias) {
                    $this->aliasModelFields($geolocation);
                }

                return $this->aliasedArray($geolocation);
            })->all();

        return ['alias' => array_flip($this->alias)] + compact('locations');
    }

    private function getHydratedGeolocationsCollection(): Collection
    {
        $locationInstance = (new ($this->getGeolocationClass())())->newInstance([], true);

        return Collection::make(array_map(
            fn($item) => (clone $locationInstance)
                ->setRawAttributes($this->aliasedArray(array_diff_key($item, ['o' => 0])), true),
            $this->geolocations['locations']
        ));
    }

    public static function isUid($value): bool
    {
        if (! is_string($value) || empty(trim($value))) {
            return false;
        }

        // check if is UUID/GUID
        $uid = preg_match('/^[\da-f]{8}-[\da-f]{4}-[\da-f]{4}-[\da-f]{4}-[\da-f]{12}$/iD', $value) > 0;
        if ($uid) {
            return true;
        }

        // check if is ULID
        $ulid = strlen($value) == 26 && strspn($value, '0123456789ABCDEFGHJKMNPQRSTVWXYZabcdefghjkmnpqrstvwxyz') == 26 && $value[0] <= '7';
        if ($ulid) {
            return true;
        }

        return false;
    }
}
