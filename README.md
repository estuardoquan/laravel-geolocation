# laravel-geolocation

Refs as of 2026-12-06; [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation) `f7438c9` (`geolocation:install publishes the models only with --uuid`).

## Context

- Package `EQ\Laravel\Geolocation`: addresses assigned to models through `model_has_addresses`; Google places in `maps`. One of the packages split from the V1 Laravel ecommerce application; Symfony equivalents of the same packages are planned (`ecommerce-website-setup.md`, Context).
- Not installed in the [`estuardoquan/ecommerce-website`](https://github.com/estuardoquan/ecommerce-website) stack; not required by [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) or [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth). Integration with those packages: `ecommerce-website-plan.md`, Phase 4a, Phase 4b, Phase 6b.

## Contents at `278bd48`

- Namespace `EQ\Laravel\Geolocation` (PSR-4 `src/`); factories `EQ\Laravel\Geolocation\Database\Factories` (`database/factories/`); `src/helpers.php` autoloaded, no functions.
- Model `src/Models/Address.php`, contract `src/Contracts/Address.php` (`@property int|string $id`, `@property int|null $map_id`, `@property string|null $zipcode`; no methods: `findById()` and `findOrCreate()` commented out, `findOrCreate()` docblock "Find or Create an address by its name and guard name."); trait `HasFactory` (`#[UseFactory(AddressFactory::class)]`). Fillable `city`, `country`, `line_1`, `line_2`, `map_id`, `state`, `zipcode`. `map()`: `belongsTo` on `map_id`. `findById()`: database query (`find()`); throws `AddressDoesNotExist`. Not cached.
- Model `src/Models/Map.php`, one row per Google place; traits `HasFactory` (`#[UseFactory(MapFactory::class)]`), `RefreshesMapCache`. `place_hash` set to `hash('sha256', place_id)` on `saving`; `findOrCreateByPlaceId()`: the map with that `place_hash` from the cached maps (`getMap()`, `getMaps()` through `MapRegistrar`), otherwise `firstOrCreate` on `place_hash`; `addresses()`: `hasMany` on `map_id`; timestamps; no contract.
- Model `src/Models/AddressPivot.php` (`MorphPivot`), pivot class of `HasAddresses::addresses()`: on `deleted`, deletes the address when no `model_has_addresses` row references it. Pivot rows deleted by a query (`newPivotQuery()->delete()`, `DB::table()`) fire no model events; the address remains. An address stored by `Address\Store` and not attached has no `model_has_addresses` row; `AddressPivot` does not act on it.
- Traits:
  - `HasAddresses`: `addresses()`, `morphToMany` through `model_has_addresses`, pivot class `AddressPivot`, pivot column from `address_pivot_key` (default `address_id`); detaches on `deleting` (with soft deletes, on force delete only).
  - `RefreshesMapCache` (`Map`): `MapRegistrar::forgetCachedMaps()` on `saved` and `deleted`.
- `src/MapRegistrar.php` (singleton): cache of every `maps` row under `geolocation.cache.key`, all columns except `cache.column_names_except` (default when absent: `[]`), attribute names aliased to letters; loaded once per instance into a collection of `geolocation.models.map` models; `getMaps(array $params, bool $onlyOne)` compares attribute values as strings; `forgetCachedMaps()` forgets the key and clears the collection; `clearMapsCollection()`.
- Actions `src/Action/<Model>/<Action>.php`, namespace `EQ\Laravel\Geolocation\Action\<Model>`; `Address\*` type-hint `Contracts\Address`, `Map\*` type-hint `Models\Map` (a `geolocation.models.map` class must extend `Models\Map`):
  - `Address/Store.php`: `handle(array $attributes)`: in one transaction on the address model's connection, `Map::findOrCreateByPlaceId($attributes['place_id'])`, address from the remaining attributes, `map()->associate()`, `save()`; returns the address; no owner.
  - `Address/Attach.php`: `handle(Model $model, Address $address)`: `InvalidArgumentException` when `$model` does not use `HasAddresses`; `$model->addresses()->attach($address)` (`AddressPivot`). The same address attached twice to the same model: primary key violation (`address_id`, `model_id`, `model_type`).
  - `Address/Detach.php`: `handle(Model $model, Address $address)`: `InvalidArgumentException` when `$model` does not use `HasAddresses`; `$model->addresses()->detach($address)`; `AddressPivot` deletes the address when no `model_has_addresses` row references it.
  - `Address/Delete.php`: `handle(Address $address)`: `$address->delete()`; the `model_has_addresses` rows of every model removed by the foreign key (cascade on delete); no pivot model events.
  - `Map/Update.php`: `handle(Map $map, string $placeId): Map`: `$map->update(['place_id' => $placeId])` in a transaction on the map's connection; `place_hash` recomputed on `saving`; maps cache cleared on `saved` (`RefreshesMapCache`). A `place_id` whose hash belongs to another map: `UniqueConstraintViolationException` (unique `place_hash`); the row is unchanged; the `$map` instance holds the new `place_id` and `place_hash` (not run). No caller in the package or `stubs/addresses` supplies a refreshed place ID.
  - `Map/Delete.php`: `handle(Map $map)`: `$map->delete()`; `map_id` set to `null` on its addresses (`on delete set null`); maps cache cleared on `deleted` (`RefreshesMapCache`). No caller in the package or `stubs/addresses`.
- `src/Http/Requests/AddressStoreRequest.php` (`FormRequest`): `city`, `country`, `line_1`, `place_id`, `state` required strings; `line_2` `sometimes`, nullable string; `zipcode` nullable string. No `max` rule (work item 27).
- Exceptions: `AddressAlreadyExists::create(string $place_id)`, `AddressDoesNotExist::withId()`.
- `config/geolocation.php`: `models` (`address`, `map`); `table_names` (`addresses`, `model_has_addresses`, `maps`); `column_names` (`address_pivot_key` `null`, `model_morph_key` `model_id`); `events_enabled` `false`; `cache` (`expiration_time` 24 hours, `key` `laravel.geolocation.cache`, `store` `default`, `column_names_except` `created_at`, `updated_at`), read by `MapRegistrar`. No comments.
- `database/migrations/create_addresses_tables.php`:
  - `maps`: `id`, `place_id` (`text`), `place_hash` (`char(64)`, unique), timestamps.
  - `addresses`: `id`, `map_id` (nullable; foreign key to `maps`, `on delete set null`; separate `foreign()` block), `city`, `country`, `line_1`, `line_2` (nullable), `state`, `zipcode` (nullable), timestamps.
  - `model_has_addresses`: `address_id` (foreign key to `addresses`, cascade on delete; separate `foreign()` block), `model_type`, `model_id`; index (`model_id`, `model_type`); primary (`address_id`, `model_id`, `model_type`).
  - `up()` forgets `geolocation.cache.key`. `down()` drops `model_has_addresses`, `addresses`, `maps`.
- `database/factories/AddressFactory.php`: `modelName()` from `geolocation.models.address`; `map_id` from `Map::findOrCreateByPlaceId()` of a generated `ChIJ…` ID; states `line_2()`, `zipcode()`.
- `database/factories/MapFactory.php`: `modelName()` from `geolocation.models.map`; `place_id` from a generated `ChIJ…` ID; `place_hash` set on `saving`.
- `src/Commands/InstallCommand.php`: `geolocation:install`. Publishes `geolocation-config`, `geolocation-migrations` and `geolocation-addresses` (`vendor:publish`, same process; existing files are not overwritten); without `--uuid`, no models and `config/geolocation.php` `models` unchanged. With `--uuid`: also publishes `geolocation-models`; `config/geolocation.php` `models.address`, `models.map` → `\App\Models\Address::class`, `\App\Models\Map::class`; in the published migration: `maps.id` and `addresses.id` (`bigIncrements('id'); // map id`, `// address id`) → `uuid('id')->primary()`; `addresses.map_id`, `model_has_addresses` `address_pivot_key` and `model_morph_key` columns: `unsignedBigInteger` → `uuid`; `HasUuids` (import and trait) added to `app/Models/Address.php` and `app/Models/Map.php` when the file extends `GeolocationAddress` or `GeolocationMap` and has no `use HasUuids;`; any other file ignored.
- `stubs/models/app/Models/` (`Address.php`, `Map.php`): `App\Models\Address` extends `Models\Address`, `App\Models\Map` extends `Models\Map`; `#[UseFactory(AddressFactory::class)]`, `#[UseFactory(MapFactory::class)]` (the attribute is read from the model's own class only, `HasFactory::getUseFactoryAttribute()`); no `HasUuids`. Publish tag `geolocation-models` (`app_path('Models/Address.php')`, `app_path('Models/Map.php')`); published by `geolocation:install --uuid`.
- `src/GeolocationServiceProvider.php`: publish tags `geolocation-config`, `geolocation-migrations`, `geolocation-models`, `geolocation-addresses`; singleton `MapRegistrar`; binds `Contracts\Address` to `geolocation.models.address`; declared in `extra.laravel.providers`. `registerCommands()`: `InstallCommand`, in the console only. `loadMigrationsFrom()`, `loadRoutesFrom()`: commented out; the migration runs after publishing (`geolocation-migrations`).
- `stubs/addresses/resources/js/` (Vue, TypeScript; 11 files): `Components/Addresses/` (`AddressContainer`, `AddressForm`, `AddressList`, `AddressMap`, `AddressSearch`, `AddressSearchList`, `AddressTabs`), `Components/ui/spinner/` (`Spinner.vue`, `index.ts`), `composables/useGoogleMaps.ts`, `types/geolocation.ts`.
  - Source: [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) `stubs/checkout/resources/js/`; `zip_code` → `zipcode`, `@/types/checkout` (`CheckoutAddress`) → `@/types/geolocation` (`Address`).
  - `types/geolocation.ts`: `Key`; `Address` (`map_id`); `AddressDraft` (`place_id`); `AddressTab`; `Map` (`id`, `place_id`, `place_hash`).
  - Addresses are created from a Google Maps place only: `AddressMap` `toDraft()` sets `place_id` from `place.id`; `AddressForm` submits `place_id`; no manual entry. The `Map` tab and `Add a new address` are disabled when `VITE_GOOGLE_API_KEY` is empty (`googleMapsEnabled`).
  - Requests: `AddressForm` `POST` `submitUrl`; `AddressContainer` `PATCH` `selectUrl`. No update, delete or detach request.
  - Imports not in `stubs/addresses`: `@/Components/ui/button`, `@/Components/ui/field`, `@/Components/ui/input`; `cn` imported from `'cn'` (`AddressSearchList`, `AddressTabs`, `Spinner`).
  - npm packages imported: [`@googlemaps/js-api-loader`](https://github.com/googlemaps/js-api-loader) (2.x API: `setOptions()`, `importLibrary()`), [`vue3-google-map`](https://github.com/inocan-group/vue3-google-map), [`@lucide/vue`](https://github.com/lucide-icons/lucide), [`@vueuse/core`](https://github.com/vueuse/vueuse), [`@inertiajs/vue3`](https://github.com/inertiajs/inertia).
  - Environment: `VITE_GOOGLE_API_KEY`; `VITE_GOOGLE_MAP_ID` (default `DEMO_MAP_ID`).
  - `AddressMap` initial center: `14.6349`, `-90.5069` (Guatemala City).
  - Publish tag `geolocation-addresses`: `stubs/addresses/resources/js` → `resource_path('js')`, file by file; files already in the application are kept (`VendorPublishCommand::moveManagedFiles()`, [`laravel/framework`](https://github.com/laravel/framework) `v13.45.0`). Published by `geolocation:install`, with or without `--uuid`. npm packages not added to `package.json`.
- `composer.json`:
  - `require`: `php` `^8.3`; [`illuminate/cache`](https://github.com/illuminate/cache), [`illuminate/contracts`](https://github.com/illuminate/contracts), [`illuminate/database`](https://github.com/illuminate/database), [`illuminate/filesystem`](https://github.com/illuminate/filesystem), [`illuminate/support`](https://github.com/illuminate/support), [`illuminate/validation`](https://github.com/illuminate/validation) `^13.0`.
  - `require-dev`: [`laravel/framework`](https://github.com/laravel/framework) `^13.45`, [`orchestra/testbench`](https://github.com/orchestral/testbench) `^11.3`.
  - `description`, `license`: absent (work item 28).
  - `composer.lock`: [`laravel/framework`](https://github.com/laravel/framework) `v13.45.0`, [`orchestra/testbench`](https://github.com/orchestral/testbench) `v11.3.1` ([`orchestra/testbench-core`](https://github.com/orchestral/testbench-core) `v11.6.2`), [`phpunit/phpunit`](https://github.com/sebastianbergmann/phpunit) `13.4.8`. `platform` `php` `^8.3`; [`symfony/*`](https://github.com/symfony/symfony) `v8.2.0` and [`phpunit/phpunit`](https://github.com/sebastianbergmann/phpunit) `13.4.8` require PHP `>=8.4.1`.
- `phpunit.xml`: suite `Geolocation` (`tests/`). Tests: `tests/AddressRegistrarTest.php` (4), `tests/AddressTest.php` (4), `tests/CacheTest.php` (6); 14 test methods. `tests/TestModels/User.php` uses `OwnsAddresses`, removed at `0134920`; `tests/AddressRegistrarTest.php`, `tests/CacheTest.php` and `tests/TestCase.php` use `AddressRegistrar`, removed at `32296f8`; the suite does not load.

## Decisions

- Package `laravel-geolocation`; the address model, table, contract, exceptions, factory and `HasAddresses` named after `Address`; `MapRegistrar` and `RefreshesMapCache` named after `Map`. Cache key `laravel.geolocation.cache`.
- Namespace `EQ\Laravel\Geolocation`, as `EQ\Laravel\Auth` and `EQ\Laravel\Ecommerce`.
- Column `zipcode`, not `zip_code`.
- Ids are big integers by default. UUID ids: `geolocation:install --uuid` (UUID key columns in the published migration; `HasUuids` added to the published models).
- Application models extend the package models (`stubs/models`, publish tag `geolocation-models`), not copies of `src/Models`. `geolocation:install --uuid` publishes them, points `models.address`, `models.map` at `App\Models` and adds `HasUuids` to the published models that extend the package models; any other file ignored, no warning. `geolocation:install` without `--uuid`: no models published, `models` unchanged. Set aside: copying the package model files, as [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) `ecommerce:init --uuid` (`InitCommand::configureUuid()`, `e85f1ba`); model stubs with `HasUuids`, copied by `geolocation:install --uuid` only, no publish tag (`fcdc6d1`); models published and config pointed at `App\Models` on every `geolocation:install` (`74ed5e4`).
- Address components: `geolocation:install` publishes `stubs/addresses` to `resources/js` (publish tag `geolocation-addresses`), with or without `--uuid`; files already in the application are kept; npm packages are not added to `package.json`.
- No owner relation: an address is assigned to a model only through `model_has_addresses` (`HasAddresses`).
- `latitude` and `longitude`: removed.
- Google places in `maps`, one row per place (unique `place_hash`); several addresses per map. `place_id` is `text`: Google states no maximum length for place IDs ([Place IDs](https://developers.google.com/maps/documentation/places/web-service/place-id)); the InnoDB index key prefix limit is 3072 bytes ([InnoDB Limits](https://dev.mysql.com/doc/refman/8.4/en/innodb-limits.html)), 768 `utf8mb4` characters. The unique key is on `place_hash`, the SHA-256 of `place_id`.
- No address controller, JSON:API schema stub, proxies or policy in the package (added at `98864d4`; removed at `67ce955` and `ec91358`).
- Actions in `src/Action/<Model>/<Action>.php`, namespace `EQ\Laravel\Geolocation\Action\<Model>` (`95cadaf`). Set aside: `src/Actions/<Action><Model>.php` (`ec91358` to `9df554f`). `Address\Store` writes the map and the address only; a model is linked to an address only through `Address\Attach` (`model_has_addresses`), which requires `HasAddresses`; `Address\Detach` requires `HasAddresses`.
- Address update: none, for now. One `addresses` row is shared through `model_has_addresses`, an order's included; an update applies to every attached model. A change of address: `Address\Detach` for the one model, then `Address\Store` and `Address\Attach` for the new address. Set aside: update of `line_2` only, `map_id` unchanged (applies to every attached model, an order's included).
- Address deletion (`Address\Delete`): for every model; the `model_has_addresses` rows of every model removed by the cascade, an order's included. Removal for one model: `Address\Detach`. Set aside: `Address\Delete` as removal for one model.
- Map place ID update (`Map\Update`) to a `place_id` present as another map: `UniqueConstraintViolationException`; the row is unchanged. Set aside: merge (addresses moved to the existing map, the map deleted).
- Morph map: not defined; `model_type` stores class names.
- `events_enabled` stays in `config/geolocation.php`; no event classes. The event names `AddressAttached`, `AddressDetached`: not in `config/geolocation.php` (config comments removed at `5e0052b`).
- Cache: `maps` only; every row under `geolocation.cache.key`, without the columns of `cache.column_names_except`, in `cache.store`, for `cache.expiration_time`; cleared on each `Map` save and delete (`RefreshesMapCache`) and by the migration's `up()`. Addresses: not cached. Set aside: one cache entry per map, keyed by `place_hash` (`32296f8`).
- An address is deleted when its last `model_has_addresses` row is deleted through `AddressPivot`: `detach()`, `sync()`, deletion of the owning model through `HasAddresses`.
- Deleting a map sets `map_id` to `null` on its addresses (`on delete set null`); the addresses and their `model_has_addresses` rows are kept. Set aside: cascade on delete (`fe63027`); addresses are also referenced by orders.
- Deleting an address deletes its `model_has_addresses` rows for every owner (`address_id`, cascade on delete); the database cascade fires no model events.
- Maps carry timestamps; the maps cache leaves out `created_at` and `updated_at` (`cache.column_names_except`), as the [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission) cache leaves out `created_at`, `updated_at` and `deleted_at` by default (`PermissionRegistrar`). Maps loaded from the cache have no timestamps. Set aside: timestamps in the maps cache (`ea9aab1` to `3e8fdcd`).
- Maps and addresses exist independently. A `maps` row without addresses is kept, reused by `findOrCreateByPlaceId()` for the same `place_hash` and included in the maps cache entry; an address without a map has `map_id` `null`.
- Cache store resolution as in [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission) (`PermissionRegistrar::getCacheStoreFromConfig()`; migration stub cache flush): an undefined `cache.store` falls back to `array` in `MapRegistrar`; the migration's `up()` passes the name to `app('cache')->store()`, which throws `InvalidArgumentException` for an undefined store. The store name, `cache.stores` and `cache.default` are application configuration.
- Migrations: foreign keys declared in a separate `$table->foreign()` block, not with `foreignId()->constrained()`; primary keys may be declared inline (`bigIncrements('id')`).

## Work items

7. Not referenced in `src`: `AddressAlreadyExists`; [`illuminate/validation`](https://github.com/illuminate/validation) in `require`. `AddressStoreRequest` extends `Illuminate\Foundation\Http\FormRequest`, provided by [`laravel/framework`](https://github.com/laravel/framework) (`require-dev`); [`illuminate/http`](https://github.com/illuminate/http), [`illuminate/routing`](https://github.com/illuminate/routing), [`illuminate/auth`](https://github.com/illuminate/auth) not in `require`. `InstallCommand` extends `Illuminate\Console\Command` ([`illuminate/console`](https://github.com/illuminate/console) not in `require`) and calls `config_path()`, `database_path()`, `app_path()` ([`laravel/framework`](https://github.com/laravel/framework) helpers). No effect in an application with [`laravel/framework`](https://github.com/laravel/framework). Status: warning.
9. Tests: the suite does not load; test setup and tests use `owner()`, `owner_morph_key`, `latitude`, `longitude`, `addresses.place_id` and `AddressRegistrar`. `tests/CreateAddressCustomTables.php`: tracked, last changed at `f8156f9` (`latitude`, `longitude`, `addresses.place_id`; no `maps`); rewritten by `TestCase::prepareMigration()` (`file_put_contents()`) on each run. `prepareMigration()` replaces every `bigIncrements` with `uuid`, `maps.id` included; `addresses.map_id` stays `unsignedBigInteger`. `TestCase::getEnvironmentSetUp()` sets `locations.models.location`, not a key of `config/geolocation.php` (present since `6eb6b93`). `tests/TestModels/Address.php`: primary key `address_test_id` (UUID), `SoftDeletes`. Status: parked.

Work items 10 ([`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) settings page) and 11 ([`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) addresses): `ecommerce-website-plan.md`, Phase 6b and Phase 4a.

23. `model_has_addresses` `model_id` (`column_names.model_morph_key`): `unsignedBigInteger`; `uuid` after `geolocation:install --uuid`; `model_morph_key` changes the column name, not its type. One column type for every owner model: owners with integer keys and owners with UUID keys in one application: not covered. `App\Models\User` under `laravel-auth:install --uuid`: UUID primary key. Status: warning.
25. Maps cache and transactions: `RefreshesMapCache` forgets the cache on `saved` and `deleted` inside the transaction of `Address\Store` and `Map\Update`, not after commit. A cache load later in the same transaction (a second `Address\Store` inside an outer transaction) writes the uncommitted `maps` row to `cache.store`; after a rollback, `findOrCreateByPlaceId()` returns a map id with no row until the next `Map` save or delete or the end of `cache.expiration_time`. Source reading; not run. Status: unverified.
27. `src/Http/Requests/AddressStoreRequest.php`: no `max` rule; `city`, `country`, `line_1`, `line_2`, `state`, `zipcode` are `string` columns (length 255, `Schema\Builder::$defaultStringLength`). Status: warning.
28. `composer.json`: no `description` (`composer validate`: publish error); no `license` (`composer validate`: warning). `composer.lock` in sync with `composer.json`. Status: warning.

## Next steps

At `f7438c9`:

| Status | Work items |
|---|---|
| unverified | 25 |
| warning | 7, 23, 27, 28 |
| parked | 9 |

Not run at `278bd48`: `Action\Address\Detach`, `Action\Address\Delete`, `Action\Map\Update`, `Action\Map\Delete`; `AddressStoreRequest` `zipcode` `nullable` with `stubs/addresses` `AddressForm`; PHPUnit (work item 9).

Not run at `3e8fdcd`: maps cache with `cache.column_names_except` `created_at`, `updated_at`.

Not run at `74ed5e4`: `geolocation:install` with and without `--uuid`; publish tag `geolocation-models`; `MapFactory`; `stubs/models`. Applied to copies: the `--uuid` migration replacements (every `bigIncrements` and `unsignedBigInteger` replaced), the config replacements, `addHasUuids()` on both stubs (one `use HasUuids;` after two runs; `php -l`: no syntax errors), on a model not extending the package model and on a missing file (both unchanged).

Not run at `f7438c9`: publish tag `geolocation-addresses`; `geolocation:install` with it.

## Known issues of `6eb6b93`

| Issue | Status |
|---|---|
| 4. Event names in config, no `src/Events`, `events_enabled` not read | kept (Decisions) |
