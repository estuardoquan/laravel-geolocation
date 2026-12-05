<?php

namespace EQ\Laravel\Geolocation;

use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Database\Eloquent\Collection;

class MapRegistrar
{
    protected Repository $cache;

    protected CacheManager $cacheManager;

    protected string $mapClass;

    protected Collection|array|null $maps;

    public \DateInterval|int $cacheExpirationTime;

    public string $cacheKey;

    private array $alias = [];

    private array $except = [];

    /**
     * MapRegistrar constructor.
     */
    public function __construct(CacheManager $cacheManager)
    {
        $this->mapClass = config('geolocation.models.map');

        $this->cacheManager = $cacheManager;

        $this->initializeCache();
    }

    public function initializeCache(): void
    {
        $this->cacheExpirationTime = config('geolocation.cache.expiration_time')
            ?: \DateInterval::createFromDateString('24 hours');

        $this->cacheKey = config('geolocation.cache.key');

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
    public function forgetCachedMaps(): bool
    {
        $this->clearMapsCollection();

        return $this->cache->forget($this->cacheKey);
    }

    /**
     * Clear the already-loaded maps collection, so that long-running instances
     * like Octane or Swoole don't keep old data in memory.
     */
    public function clearMapsCollection(): void
    {
        $this->maps = null;
    }

    /**
     * Load maps from cache
     * And turns maps array into a \Illuminate\Database\Eloquent\Collection
     */
    private function loadMaps(): void
    {
        if ($this->maps ?? null) {
            return;
        }

        $this->maps = $this->cache->remember(
            $this->cacheKey,
            $this->cacheExpirationTime,
            fn() => $this->getSerializedMapsForCache()
        );

        $this->alias = $this->maps['alias'];

        $this->maps = $this->getHydratedMapsCollection();

        $this->alias = $this->except = [];
    }

    /**
     * Get the maps based on the passed params.
     */
    public function getMaps(array $params = [], bool $onlyOne = false): Collection
    {
        $this->loadMaps();

        $method = $onlyOne ? 'first' : 'filter';

        $maps = $this->maps->{$method}(
            static function ($map) use ($params) {
                foreach ($params as $attr => $value) {
                    if ((string) $map->getAttribute($attr) !== (string) $value) {
                        return false;
                    }
                }

                return true;
            }
        );

        if ($onlyOne) {
            $maps = new Collection($maps ? [$maps] : []);
        }

        return $maps;
    }

    public function getMapClass(): string
    {
        return $this->mapClass;
    }

    public function getCacheRepository(): Repository
    {
        return $this->cache;
    }

    public function getCacheStore(): Store
    {
        return $this->cache->getStore();
    }

    protected function getMapsFromDatabase(): Collection
    {
        return $this->mapClass::select()->get();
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
    private function getSerializedMapsForCache(): array
    {
        $this->except = config('geolocation.cache.column_names_except', [
            'created_at',
            'updated_at',
            'deleted_at'
        ]);

        $maps = $this->getMapsFromDatabase()
            ->map(function ($map) {
                if (!$this->alias) {
                    $this->aliasModelFields($map);
                }

                return $this->aliasedArray($map);
            })->all();

        return ['alias' => array_flip($this->alias)] + compact('maps');
    }

    private function getHydratedMapsCollection(): Collection
    {
        $mapInstance = (new ($this->getMapClass())())->newInstance([], true);

        return Collection::make(array_map(
            fn($item) => (clone $mapInstance)
                ->setRawAttributes($this->aliasedArray($item), true),
            $this->maps['maps']
        ));
    }
}
