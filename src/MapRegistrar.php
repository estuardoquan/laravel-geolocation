<?php

namespace EQ\Laravel\Geolocation;

use Closure;
use DateInterval;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Support\Str;

/**
 * Cache of maps (Google places), one entry per map, keyed by place_hash.
 *
 * Entry keys: "{cache.key}.{generation}.{place_hash}". The generation is stored
 * under cache.key itself; forgetting cache.key starts a new generation, which
 * invalidates every cached map at once.
 */
class MapRegistrar
{
    protected Repository $cache;

    public DateInterval|int $cacheExpirationTime;

    public string $cacheKey;

    public function __construct(protected CacheManager $cacheManager)
    {
        $this->initializeCache();
    }

    public function initializeCache(): void
    {
        $this->cacheExpirationTime = config('geolocation.cache.expiration_time')
            ?: DateInterval::createFromDateString('24 hours');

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
     * Get the cached attributes of the map for a place hash, or cache the callback's result.
     *
     * @param  Closure(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    public function rememberMap(string $placeHash, Closure $callback): array
    {
        return $this->cache->remember($this->mapKey($placeHash), $this->cacheExpirationTime, $callback);
    }

    /**
     * Forget the cached map for a place hash.
     */
    public function forgetCachedMap(string $placeHash): bool
    {
        return $this->cache->forget($this->mapKey($placeHash));
    }

    /**
     * Forget every cached map: the next read starts a new generation.
     */
    public function forgetCachedMaps(): bool
    {
        return $this->cache->forget($this->cacheKey);
    }

    /**
     * The cache key of the map for a place hash.
     */
    public function mapKey(string $placeHash): string
    {
        return $this->cacheKey.'.'.$this->generation().'.'.$placeHash;
    }

    protected function generation(): string
    {
        return $this->cache->rememberForever($this->cacheKey, fn () => Str::random(16));
    }

    public function getCacheRepository(): Repository
    {
        return $this->cache;
    }

    public function getCacheStore(): Store
    {
        return $this->cache->getStore();
    }
}
