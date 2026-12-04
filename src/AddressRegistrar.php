<?php

namespace EQ\Laravel\Geolocation;

use EQ\Laravel\Geolocation\Contracts\Address;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Database\Eloquent\Collection;

class AddressRegistrar
{
    protected Repository $cache;

    protected CacheManager $cacheManager;

    protected string $addressClass;

    protected Collection|array|null $addresses;

    public string $pivotAddress;

    public \DateInterval|int $cacheExpirationTime;

    public string $cacheKey;

    private array $alias = [];

    private array $except = [];

    /**
     * AddressRegistrar constructor.
     */
    public function __construct(CacheManager $cacheManager)
    {
        $this->addressClass = config('geolocation.models.address');

        $this->cacheManager = $cacheManager;

        $this->initializeCache();
    }

    public function initializeCache(): void
    {
        $this->cacheExpirationTime = config('geolocation.cache.expiration_time')
            ?: \DateInterval::createFromDateString('24 hours');

        $this->cacheKey = config('geolocation.cache.key');

        $this->pivotAddress = config('geolocation.column_names.address_pivot_key')
            ?: 'address_id';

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
    public function forgetCachedAddresses(): bool
    {
        $this->clearAddressesCollection();

        return $this->cache->forget($this->cacheKey);
    }

    /**
     * Clear already-loaded addresses collection.
     * This is only intended to be called by the GeolocationServiceProvider on boot,
     * so that long-running instances like Octane or Swoole don't keep old data in memory.
     */
    public function clearAddressesCollection(): void
    {
        $this->addresses = null;
    }

    /**
     * Load locations from cache
     * And turns locations array into a \Illuminate\Database\Eloquent\Collection
     */
    private function loadAddresses(): void
    {
        if ($this->addresses ?? null) {
            return;
        }

        $this->addresses = $this->cache->remember(
            $this->cacheKey,
            $this->cacheExpirationTime,
            fn() => $this->getSerializedAddressesForCache()
        );

        $this->alias = $this->addresses['alias'];

        $this->addresses = $this->getHydratedAddressesCollection();

        $this->alias = $this->except = [];
    }

    /**
     * Get the addresses based on the passed params.
     */
    public function getAddresses(array $params = [], bool $onlyOne = false): Collection
    {
        $this->loadAddresses();

        $method = $onlyOne ? 'first' : 'filter';

        $addresses = $this->addresses->{$method}(
            static function ($address) use ($params) {
                foreach ($params as $attr => $value) {
                    if ($address->getAttribute($attr) != $value) {
                        return false;
                    }
                }

                return true;
            }
        );

        if ($onlyOne) {
            $addresses = new Collection($addresses ? [$addresses] : []);
        }

        return $addresses;
    }

    public function setAddressClass($addressClass)
    {
        $this->addressClass = $addressClass;

        config()->set('geolocation.models.address', $addressClass);

        app()->bind(Address::class, $addressClass);

        return $this;
    }

    public function getAddressClass(): string
    {
        return $this->addressClass;
    }

    public function getCacheRepository(): Repository
    {
        return $this->cache;
    }

    public function getCacheStore(): Store
    {
        return $this->cache->getStore();
    }

    protected function getAddress(): Collection
    {
        return $this->addressClass::select()->get();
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
    private function getSerializedAddressesForCache(): array
    {
        $this->except = config('geolocation.cache.column_names_except', [
            'created_at',
            'updated_at',
            'deleted_at'
        ]);

        $locations = $this->getAddress()
            ->map(function ($address) {
                if (!$this->alias) {
                    $this->aliasModelFields($address);
                }

                return $this->aliasedArray($address);
            })->all();

        return ['alias' => array_flip($this->alias)] + compact('locations');
    }

    private function getHydratedAddressesCollection(): Collection
    {
        $locationInstance = (new ($this->getAddressClass())())->newInstance([], true);

        return Collection::make(array_map(
            fn($item) => (clone $locationInstance)
                ->setRawAttributes($this->aliasedArray(array_diff_key($item, ['o' => 0])), true),
            $this->addresses['locations']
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
