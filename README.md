# laravel-geolocation

Refs as of 2026-12-06; [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation) `278bd48` (`migration 44`).

## Context

- Package `EQ\Laravel\Geolocation`: addresses assigned to models through `model_has_addresses`; Google places in `maps`. One of the packages split from the V1 Laravel ecommerce application; Symfony equivalents of the same packages are planned (`ecommerce-website-setup.md`, Context).
- Not installed in the [`estuardoquan/ecommerce-website`](https://github.com/estuardoquan/ecommerce-website) stack; not required by [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) or [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth). Integration with those packages: `ecommerce-website-plan.md`, Phase 4a, Phase 4b, Phase 6b.

## Contents at `278bd48`

- Namespace `EQ\Laravel\Geolocation` (PSR-4 `src/`); factories `EQ\Laravel\Geolocation\Database\Factories` (`database/factories/`); `src/helpers.php` autoloaded, no functions.
- Model `src/Models/Address.php`, contract `src/Contracts/Address.php` (`@property int|null $map_id`, `@property string|null $zipcode`); trait `HasFactory` (`#[UseFactory(AddressFactory::class)]`). Fillable `city`, `country`, `line_1`, `line_2`, `map_id`, `state`, `zipcode`. `map()`: `belongsTo` on `map_id`. `findById()`: database query (`find()`); throws `AddressDoesNotExist`. Not cached.
- Model `src/Models/Map.php`, one row per Google place; trait `RefreshesMapCache`. `place_hash` set to `hash('sha256', place_id)` on `saving`; `findOrCreateByPlaceId()`: the map with that `place_hash` from the cached maps (`getMap()`, `getMaps()` through `MapRegistrar`), otherwise `firstOrCreate` on `place_hash`; `addresses()`: `hasMany` on `map_id`; timestamps.
- Model `src/Models/AddressPivot.php` (`MorphPivot`), pivot class of `HasAddresses::addresses()`: on `deleted`, deletes the address when no `model_has_addresses` row references it.
- Traits:
  - `HasAddresses`: `addresses()`, `morphToMany` through `model_has_addresses`, pivot class `AddressPivot`, pivot column from `address_pivot_key` (default `address_id`); detaches on `deleting` (with soft deletes, on force delete only).
  - `RefreshesMapCache` (`Map`): `MapRegistrar::forgetCachedMaps()` on `saved` and `deleted`.
- `src/MapRegistrar.php` (singleton): cache of every `maps` row under `geolocation.cache.key`, all columns including timestamps (`cache.column_names_except`, default `[]`), attribute names aliased to letters; loaded once per instance into a collection of `geolocation.models.map` models; `getMaps(array $params, bool $onlyOne)` compares attribute values as strings; `forgetCachedMaps()` forgets the key and clears the collection; `clearMapsCollection()`.
- Actions `src/Action/<Model>/<Action>.php`, namespace `EQ\Laravel\Geolocation\Action\<Model>`:
  - `Address/Store.php`: `handle(array $attributes)`: in one transaction on the address model's connection, `Map::findOrCreateByPlaceId($attributes['place_id'])`, address from the remaining attributes, `map()->associate()`, `save()`; returns the address; no owner.
  - `Address/Attach.php`: `handle(Model $model, Address $address)`: `InvalidArgumentException` when `$model` does not use `HasAddresses`; `$model->addresses()->attach($address)` (`AddressPivot`). The same address attached twice to the same model: primary key violation (`address_id`, `model_id`, `model_type`).
  - `Address/Detach.php`: `handle(Model $model, Address $address)`: `InvalidArgumentException` when `$model` does not use `HasAddresses`; `$model->addresses()->detach($address)`; `AddressPivot` deletes the address when no `model_has_addresses` row references it.
  - `Address/Delete.php`: `handle(Address $address)`: `$address->delete()`; the `model_has_addresses` rows of every model removed by the foreign key (cascade on delete); no pivot model events.
  - `Map/Update.php`: `handle(Map $map, string $placeId): Map`: `$map->update(['place_id' => $placeId])` in a transaction on the map's connection; `place_hash` recomputed on `saving`; maps cache cleared on `saved` (`RefreshesMapCache`). A `place_id` whose hash belongs to another map: `UniqueConstraintViolationException` (unique `place_hash`); the row is unchanged; the `$map` instance holds the new `place_id` and `place_hash` (not run).
  - `Map/Delete.php`: `handle(Map $map)`: `$map->delete()`; `map_id` set to `null` on its addresses (`on delete set null`); maps cache cleared on `deleted` (`RefreshesMapCache`).
- `src/Http/Requests/AddressStoreRequest.php` (`FormRequest`): `city`, `country`, `line_1`, `place_id`, `state` required strings; `line_2` `sometimes`, nullable string; `zipcode` nullable string.
- Exceptions: `AddressAlreadyExists::create(string $place_id)`, `AddressDoesNotExist::withId()`.
- `config/geolocation.php`: `models` (`address`, `map`); `table_names` (`addresses`, `model_has_addresses`, `maps`); `column_names` (`address_pivot_key` `null`, `model_morph_key` `model_id`); `events_enabled` `false`; `cache` (`expiration_time` 24 hours, `key` `estuardoquan.geolocations.cache`, `store` `default`), read by `MapRegistrar`.
- `database/migrations/create_addresses_tables.php`:
  - `maps`: `id`, `place_id` (`text`), `place_hash` (`char(64)`, unique), timestamps.
  - `addresses`: `id`, `map_id` (nullable; foreign key to `maps`, `on delete set null`; separate `foreign()` block), `city`, `country`, `line_1`, `line_2` (nullable), `state`, `zipcode` (nullable), timestamps.
  - `model_has_addresses`: `address_id` (foreign key to `addresses`, cascade on delete; separate `foreign()` block), `model_type`, `model_id`; index (`model_id`, `model_type`); primary (`address_id`, `model_id`, `model_type`).
  - `up()` forgets `geolocation.cache.key`. `down()` drops `model_has_addresses`, `addresses`, `maps`.
- `database/factories/AddressFactory.php`: `modelName()` from `geolocation.models.address`; `map_id` from `Map::findOrCreateByPlaceId()` of a generated `ChIJ…` ID; states `line_2()`, `zipcode()`.
- `src/GeolocationServiceProvider.php`: publish tags `geolocation-config`, `geolocation-migrations`; singleton `MapRegistrar`; binds `Contracts\Address` to `geolocation.models.address`; declared in `extra.laravel.providers`.
- `stubs/addresses/resources/js/` (Vue, TypeScript; 11 files): `Components/Addresses/` (`AddressContainer`, `AddressForm`, `AddressList`, `AddressMap`, `AddressSearch`, `AddressSearchList`, `AddressTabs`), `Components/ui/spinner/` (`Spinner.vue`, `index.ts`), `composables/useGoogleMaps.ts`, `types/address.ts`.
  - Source: [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) `stubs/checkout/resources/js/`; `zip_code` → `zipcode`, `@/types/checkout` (`CheckoutAddress`) → `@/types/address` (`Address`).
  - Addresses are created from a Google Maps place only: `AddressMap` `toDraft()` sets `place_id` from `place.id`; `AddressForm` submits `place_id`; no manual entry. The `Map` tab and `Add a new address` are disabled when `VITE_GOOGLE_API_KEY` is empty (`googleMapsEnabled`).
  - Requests: `AddressForm` `POST` `submitUrl`; `AddressContainer` `PATCH` `selectUrl`. No update, delete or detach request.
  - No command copies them to an application.
- `composer.json`:
  - `require`: `php` `^8.3`; [`illuminate/cache`](https://github.com/illuminate/cache), [`illuminate/contracts`](https://github.com/illuminate/contracts), [`illuminate/database`](https://github.com/illuminate/database), [`illuminate/filesystem`](https://github.com/illuminate/filesystem), [`illuminate/support`](https://github.com/illuminate/support), [`illuminate/validation`](https://github.com/illuminate/validation) `^13.0`.
  - `require-dev`: [`laravel/framework`](https://github.com/laravel/framework) `^13.45`, [`orchestra/testbench`](https://github.com/orchestral/testbench) `^11.3`, [`laravel-json-api/testing`](https://github.com/laravel-json-api/testing) `^3.3`.
  - `composer.lock`: [`laravel/framework`](https://github.com/laravel/framework) `v13.45.0`, [`orchestra/testbench`](https://github.com/orchestral/testbench) `v11.3.1` ([`orchestra/testbench-core`](https://github.com/orchestral/testbench-core) `v11.6.2`), [`phpunit/phpunit`](https://github.com/sebastianbergmann/phpunit) `13.4.8`, [`laravel-json-api/testing`](https://github.com/laravel-json-api/testing) `v3.3.0`.
- `phpunit.xml`: suite `Geolocation` (`tests/`). Tests: `tests/AddressRegistrarTest.php` (4), `tests/AddressTest.php` (4), `tests/CacheTest.php` (6); 14 test methods. `tests/TestModels/User.php` uses `OwnsAddresses`, removed at `0134920`; `tests/AddressRegistrarTest.php`, `tests/CacheTest.php` and `tests/TestCase.php` use `AddressRegistrar`, removed at `32296f8`; the suite does not load.
- `new.patch`: absent; committed at `f7e2bc5`, replaced at `9adc8bd`, removed at `9df554f`.

## Decisions

- Package `laravel-geolocation`; the address model, table, contract, exceptions, factory and `HasAddresses` named after `Address`; `MapRegistrar` and `RefreshesMapCache` named after `Map`. Cache key `estuardoquan.geolocations.cache` kept.
- Namespace `EQ\Laravel\Geolocation`, as `EQ\Laravel\Auth` and `EQ\Laravel\Ecommerce`.
- Column `zipcode`, not `zip_code`.
- Ids are big integers. UUID ids: deferred.
- No owner relation: an address is assigned to a model only through `model_has_addresses` (`HasAddresses`).
- `latitude` and `longitude`: removed.
- Google places in `maps`, one row per place (unique `place_hash`); several addresses per map. `place_id` is `text`: Google states no maximum length for place IDs ([Place IDs](https://developers.google.com/maps/documentation/places/web-service/place-id)); the InnoDB index key prefix limit is 3072 bytes ([InnoDB Limits](https://dev.mysql.com/doc/refman/8.4/en/innodb-limits.html)), 768 `utf8mb4` characters. The unique key is on `place_hash`, the SHA-256 of `place_id`.
- No address controller, JSON:API schema stub, proxies or policy in the package (added at `98864d4`; removed at `67ce955` and `ec91358`).
- Actions in `src/Action/<Model>/<Action>.php`, namespace `EQ\Laravel\Geolocation\Action\<Model>` (`95cadaf`). Set aside: `src/Actions/<Action><Model>.php` (`ec91358` to `9df554f`). `Address\Store` writes the map and the address only; a model is linked to an address only through `Address\Attach` (`model_has_addresses`), which requires `HasAddresses`; `Address\Detach` requires `HasAddresses`.
- Address update (`UpdateAddress`): set aside; an address attached to a model and to an order would be changed for the order too (work item 12).
- Address deletion (`Address\Delete`): for every model; the `model_has_addresses` rows of every model removed by the cascade, an order's included. Removal for one model: `Address\Detach`. Set aside: `Address\Delete` as removal for one model.
- Map place ID update (`Map\Update`) to a `place_id` present as another map: `UniqueConstraintViolationException`; the row is unchanged. Set aside: merge (addresses moved to the existing map, the map deleted).
- `FindOrCreateMap` action: set aside; `Map::findOrCreateByPlaceId()` is called directly (`Address\Store`, `AddressFactory`).
- Morph map: not defined; `model_type` stores class names.
- `events_enabled` and the event names `AddressAttached`, `AddressDetached` stay in `config/geolocation.php`; no event classes.
- Cache: `maps` only; every row under `geolocation.cache.key`, in `cache.store`, for `cache.expiration_time`; cleared on each `Map` save and delete (`RefreshesMapCache`) and by the migration's `up()`. Addresses: not cached. Set aside: one cache entry per map, keyed by `place_hash` (`32296f8`).
- An address is deleted when its last `model_has_addresses` row is deleted through `AddressPivot`: `detach()`, `sync()`, deletion of the owning model through `HasAddresses`.
- Deleting a map sets `map_id` to `null` on its addresses (`on delete set null`); the addresses and their `model_has_addresses` rows are kept. Set aside: cascade on delete (`fe63027`); addresses are also referenced by orders.
- Deleting an address deletes its `model_has_addresses` rows for every owner (`address_id`, cascade on delete); the database cascade fires no model events.
- Maps carry timestamps; the maps cache holds every column, timestamps included.
- Migrations: foreign keys declared in a separate `$table->foreign()` block, not with `foreignId()->constrained()`; primary keys may be declared inline (`bigIncrements('id')`).

## Work items

1. `StoreAddress::handle()` calls `$address->owner()->associate($owner)`; `owner()` removed at `0134920`. Status: resolved at `be9d946` (`handle(array $attributes)`, no owner); model link through `AttachAddress` (`cdb9e76`).
2. `addresses.map_id`: no `on delete` action; a `maps` row with addresses cannot be deleted. Status: resolved at `18ed2fc` (`on delete set null`); cascade on delete at `fe63027` replaced.
3. `maps` rows without addresses remain after their addresses are deleted. Since `e5bdb0e`, addresses are deleted with their last `model_has_addresses` row. A remaining row is reused by `findOrCreateByPlaceId()` for the same `place_hash` and is included in the maps cache entry. `Action\Map\Delete` (`9df554f`): no caller. Status: warning.
4. `addresses` rows without `model_has_addresses` rows remain after a detach or the deletion of the model. Status: resolved at `e5bdb0e` (`AddressPivot`). Pivot rows deleted by a query (`newPivotQuery()->delete()`, `DB::table()`) fire no model events; the address remains. An address stored by `StoreAddress` and not attached has no `model_has_addresses` row; `AddressPivot` does not act on it.
5. Cache: `AddressRegistrar` stores every `addresses` row under one key; `RefreshesAddressCache` forgets it on each save and delete; `Address::findById()` is the only reader; `setAddressClass()`, run on each read, writes `geolocation.models.address` and rebinds the contract; `HasAddresses` reads the pivot column name from the registrar; the migration forgets the key; config `cache` block. Status: resolved at `32296f8` and `afea1e8`: `maps` cached under one key (`MapRegistrar`); addresses not cached; no counterpart of `setAddressClass()`; `HasAddresses` reads the pivot column name from config.
6. Install command (config, migration, `stubs/addresses`). Config and migration: publish tags `geolocation-config`, `geolocation-migrations`; `stubs/addresses`: no command. Status: deferred.
7. Not referenced in `src`: `AddressAlreadyExists`; [`illuminate/validation`](https://github.com/illuminate/validation) in `require`. `AddressStoreRequest` extends `Illuminate\Foundation\Http\FormRequest`, provided by [`laravel/framework`](https://github.com/laravel/framework) (`require-dev`); [`illuminate/http`](https://github.com/illuminate/http), [`illuminate/routing`](https://github.com/illuminate/routing), [`illuminate/auth`](https://github.com/illuminate/auth) not in `require`. No effect in an application with [`laravel/framework`](https://github.com/laravel/framework). Status: warning.
8. `new.patch` at the repository root. Removed at `fe63027`; committed at `ea9aab1`; removed at `cdb9e76`. Status: resolved.
9. Tests: the suite does not load; test setup and tests use `owner()`, `owner_morph_key`, `latitude`, `longitude`, `addresses.place_id` and `AddressRegistrar`. Status: parked.

Work items 10 ([`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) settings page) and 11 ([`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) addresses): `ecommerce-website-plan.md`, Phase 6b and Phase 4a.

12. `UpdateAddress`: address fields; `place_id` → `Map::findOrCreateByPlaceId()` and `map()->associate()`; one transaction. An address shared with another model (an order) is changed for that model too. Status: set aside (Decisions).
13. `DeleteAddress`: `Address::delete()`; the `model_has_addresses` rows of every model removed (cascade). Decision: for all models (Decisions). Status: resolved at `9df554f`; `Action\Address\Delete` at `95cadaf`.
14. `DetachAddress`: `$model->addresses()->detach($address)`; `AddressPivot` deletes the address after its last row. Status: resolved at `9df554f`; `Action\Address\Detach` at `95cadaf`.
15. `FindOrCreateMap`: `Map::findOrCreateByPlaceId()`, present as a model method. Status: set aside (Decisions).
16. `UpdateMap` (place ID refresh): new `place_id` → new `place_hash` (`saving`); maps cache cleared (`RefreshesMapCache`); one transaction. Decision: the new `place_id` present as another map → `UniqueConstraintViolationException` (Decisions). Status: resolved at `9df554f`; `Action\Map\Update` at `95cadaf`. No caller in the package or `stubs/addresses` supplies a refreshed place ID.
17. `DeleteMap`: `map_id` set to `null` on its addresses (`on delete set null`); maps cache cleared. Status: resolved at `9df554f`; `Action\Map\Delete` at `95cadaf`.
18. `src/Contracts/Address.php`: `@property int $map_id`; `addresses.map_id` nullable since `18ed2fc`. Status: resolved at `9adc8bd` (`@property int|null $map_id`).
19. `src/Http/Requests/AddressStoreRequest.php`: `zipcode` `string`, without `nullable`. `stubs/addresses` `AddressForm.vue` submits `zipcode` `''` for a place without a postal code (`AddressMap` `toDraft()`); `ConvertEmptyStringsToNull` converts it to `null`, which fails `string`. `src/Contracts/Address.php`: `@property string $zipcode`; `addresses.zipcode` nullable. Status: resolved at `f7e2bc5` (`nullable`; `@property string|null $zipcode`). Not run.
20. `config/geolocation.php`: no `cache.column_names_except`; read by `MapRegistrar::getSerializedMapsForCache()` with default `[]`. Status: open.
21. `HasAddresses` `deleting`: `$model->addresses()->detach()` without ids. `InteractsWithPivotTable::detach()` uses the pivot class (`detachUsingCustomClass()`) only with ids; without ids it deletes through `newPivotQuery()`, and `AddressPivot` `deleted` is not fired. Source reading; not verified against the locked framework version (`composer.lock`); conflicts with `pivot-check.php` ("detach all", "owner deletion": passed). Status: unverified.
22. `composer.json` `require-dev`: [`laravel-json-api/testing`](https://github.com/laravel-json-api/testing) `^3.3`; no JSON:API code in the package since `67ce955`. Status: open.
23. `model_has_addresses` `model_id` (`column_names.model_morph_key`): `unsignedBigInteger`. `config/geolocation.php` comment: name it `model_uuid` for UUID primary keys; the column type does not change with the name. `App\Models\User` under `laravel-auth:install --uuid`: UUID primary key. Decisions: ids are big integers; UUID ids deferred. Status: open.

## Next steps

At `278bd48`:

| Status | Work items |
|---|---|
| open | 20, 22, 23 |
| unverified | 21 |
| warning | 3, 7 |
| deferred | 6 |
| parked | 9 |
| set aside | 12, 15 |

## Changes since `6eb6b93`

Commit messages `migration 0` to `migration 44`.

| Ref | Change |
|---|---|
| `066d553` | `phpunit.xml` added; `.gitignore` reduced to package entries; `cache.key` comment |
| `9d801ff` | Namespace `EQ\LaravelGeolocation` → `EQ\Laravel\Geolocation` |
| `ed15269` | `composer.json`: valid JSON, `require` (`php`, `illuminate/*` `^13.0`), `require-dev` [`laravel/framework`](https://github.com/laravel/framework) `^13.45`, [`orchestra/testbench`](https://github.com/orchestral/testbench) `^11.3`, [`laravel-json-api/testing`](https://github.com/laravel-json-api/testing) `^3.3`, provider class `EQ\Laravel\Geolocation\GeolocationServiceProvider`. Migration `down()`: `model_has_geolocations` dropped first |
| `36cceb5` | `Geolocation` → `Address`: model, contract, registrar, exceptions, traits (`HasAddresses`, `OwnsAddresses`, `RefreshesAddressCache`), tables (`addresses`, `model_has_addresses`), config keys, migration file `create_addresses_tables.php`, tests. `composer.lock` on Laravel 13 |
| `98864d4` | `AddressFactory`; `latitude` `decimal(8, 6)`, `longitude` `decimal(9, 6)`; settings `AddressController`, `AddressStoreRequest`; JSON:API `Admin`/`Shop` `Address` proxies, `AddressPolicy`, `AddressSchema` stub; `stubs/addresses/resources/js/`. `require` [`inertiajs/inertia-laravel`](https://github.com/inertiajs/inertia-laravel) `^3.8`, [`laravel-json-api/laravel`](https://github.com/laravel-json-api/laravel) `^5.3.1` |
| `5322087` | `composer.lock` for `98864d4` |
| `f9bc333` | `place_id` required in `AddressStoreRequest`; JS stubs: `place_id` in `types/address.ts`, `AddressMap`, `AddressForm`; manual entry removed |
| `d6bdeb3` | `AddressStoreRequest`: `zipcode` rule |
| `03b6e98` | `AddressStoreRequest` → `src/Http/Requests/` |
| `67ce955` | JSON:API proxies, `AddressPolicy`, `AddressSchema` stub and [`laravel-json-api/laravel`](https://github.com/laravel-json-api/laravel) removed |
| `ec91358` | Settings `AddressController` and base `Controller` removed; `src/Actions/StoreAddress.php` added; [`inertiajs/inertia-laravel`](https://github.com/inertiajs/inertia-laravel) → [`illuminate/validation`](https://github.com/illuminate/validation) |
| `42cfacd` | `addresses`: `model_type`, `owner_morph_key` and their index removed; unique (`model_id`, `model_type`, `place_id`) → unique `place_id` |
| `0c753d3` | Unique `place_id` declared inline |
| `0134920` | `OwnsAddresses`, `Address::owner()`, `owner_morph_key` removed; `AddressAlreadyExists::create(string $place_id)` |
| `f8156f9` | Unique `place_id` removed; `Address::boot()` duplicate check and the `StoreAddress` duplicate handling removed |
| `bbd9d2c` | `latitude`, `longitude` removed from `Address` fillable and casts |
| `e692c0c` | `latitude`, `longitude` columns and contract properties removed |
| `ed55816` | Table `maps` and model `Map`; `addresses.place_id` → `addresses.map_id`; `StoreAddress` and `AddressFactory` through `Map::findOrCreateByPlaceId()`; config `models.map`, `table_names.maps` |
| `32296f8` | `AddressRegistrar` and `RefreshesAddressCache` removed; `Address::findById()`: database query; `HasAddresses` reads `address_pivot_key` from config; `MapRegistrar`: one cache entry per map, keyed by `place_hash` under a generation key |
| `afea1e8` | `MapRegistrar`: every `maps` row under one key, layout of the former `AddressRegistrar`; `RefreshesMapCache`; `Map::getMaps()`, `Map::getMap()`; `findOrCreateByPlaceId()` reads the cached maps |
| `e5bdb0e` | `AddressPivot`; `HasAddresses::addresses()` `->using(AddressPivot::class)` |
| `fe63027` | `addresses.map_id`: foreign key to `maps`, cascade on delete; `new.patch` removed |
| `8f6d0e7` | Migration: comment on the `map_id` foreign key |
| `18ed2fc` | `addresses.map_id` nullable; foreign key `on delete set null`, replacing cascade on delete |
| `825d942` | `model_has_addresses.address_id` foreign key: `->OnDelete('cascade')`; no `on delete` clause generated (`Fluent` stores the attribute as `OnDelete`; the schema grammar reads `onDelete`) |
| `8ac78f9` | `->onDelete('cascade')`; `on delete cascade` generated |
| `80f7aba` | `maps`: timestamps |
| `ea9aab1` | `Map`: `$timestamps = false` removed; `MapRegistrar`: `cache.column_names_except` default `[]` (timestamps cached) |
| `d1cc996` | `StoreAddress`: transaction on the address model's connection; `$owner->addresses()->attach($address)` replaces `owner()->associate()`; owner check commented out |
| `cdb9e76` | `AttachAddress` (owner check, `attach()`); `StoreAddress` attaches through `AttachAddress`; `new.patch` removed |
| `be9d946` | `StoreAddress::handle(array $attributes)`: no owner, no attach |
| `797b00b` | `AttachAddress::handle(Model $model, Address $address)`; `HasAddresses` check commented out |
| `62e0840` | `AttachAddress`: docblock; `InvalidArgumentException` import commented out |
| `4249b71` | `AttachAddress`: `HasAddresses` check restored; `StoreAddress`: unused constructor and `Model` import removed |
| `5ea8a87` | `StoreAddress`: docblock description and `@param` |
| `4990592` | `StoreAddress`: docblock `@throws` removed |
| `58c5b9b` | `StoreAddress`: docblock `@param` type (values nullable) |
| `f7e2bc5` | `AddressStoreRequest`: `zipcode` `nullable`; contract: `@property string\|null $zipcode` |
| `9adc8bd` | Contract: `@property int\|null $map_id` |
| `9df554f` | `src/Actions/`: `DeleteAddress`, `DetachAddress`, `UpdateMap`, `DeleteMap` |
| `95cadaf` | Actions moved to `src/Action/<Model>/<Action>.php`, namespace `EQ\Laravel\Geolocation\Action\<Model>`: `Address\Store`, `Address\Attach`, `Address\Detach`, `Address\Delete`, `Map\Update`, `Map\Delete`; `src/Actions/` removed |
| `278bd48` | `Action\Map\Update`: `*` after the closing brace removed (parse error at `9df554f`, `95cadaf`) |

*`ec91358`, `42cfacd`, `0134920`, `f8156f9`, `e692c0c`, `ed55816`, `32296f8`, `afea1e8`, `e5bdb0e`, `ea9aab1`, `f7e2bc5`, `9adc8bd` commit `new.patch` at the root; `6d74dd1`, `74b87e4`, `bbd9d2c`, `c09241f`, `fe63027`, `cdb9e76`, `9df554f` remove it. `f9bc333` commits `laravel-geolocation-place-id.patch`; `03b6e98` removes it.*

## Checks

Behaviour checks at `58c5b9b` (2026-12-05):

| Script | Scope | Result |
|---|---|---|
| `onekey-check.php` | Maps cache under one key: load, in-memory reads, cache store reads, cleared on `Map` save and delete and by the migration's `up()`; addresses not cached; `findById()` on a missing id | 20 checks passed, 0 failed |
| `pivot-check.php` | `AddressPivot`: attach, detach one, detach all, `sync()`, owner deletion, address shared by two owners of the same type and of different types, same `model_id` under two owner types, pivot row deleted by a query | 25 checks passed, 0 failed |
| `map-setnull-check.php` | `Map` deletion: addresses kept with `map_id` `null`; schema: `map_id` nullable, `address_id` cascade on delete | 10 checks passed, 0 failed |
| `map-timestamps-check.php` | `maps` timestamps in the database and in the cache entry; cached `created_at`, `updated_at` equal to the database, Carbon instances; save of a cached model | 8 checks passed, 0 failed |
| `attach-model.php` | `AttachAddress` with a `HasAddresses` model and with a model without it | 1 pivot row; `InvalidArgumentException` |
| `store-no-owner.php` | `StoreAddress`, then a failed `AttachAddress`, then attach and detach | after store: maps 1, addresses 1, pivots 0; after the failed attach: unchanged; after attach and detach: maps 1, addresses 0, pivots 0 |

*Scripts in the session workspace, not in the repository. PHP `8.3.6`; dependencies installed with `--ignore-platform-req=php` (`composer.lock` requires PHP 8.4); container, config repository, cache (array store, `serialize` `true`) and SQLite in memory (Capsule) wired by hand; PHPUnit not run.*

Checks at `278bd48`: `php -l` of every tracked PHP file in `src/`: no syntax errors. `Action\Address\Detach`, `Action\Address\Delete`, `Action\Map\Update`, `Action\Map\Delete`: not run.

## Known issues of `6eb6b93`

| Issue | Status |
|---|---|
| 1. `composer.json` not valid JSON | resolved `ed15269` |
| 2. `extra.laravel.providers` class | resolved `ed15269` |
| 3. No `require`; [`orchestra/testbench`](https://github.com/orchestral/testbench) `^10.6` | resolved `ed15269` |
| 4. Event names in config, no `src/Events`, `events_enabled` not read | kept (Decisions) |
| 5. `down()` drop order | resolved `ed15269` |
| 6. No `phpunit.xml` | resolved `066d553` |
| 7. `cache.key` comment | resolved `066d553` |
| 8. Application `.gitignore` | resolved `066d553` |
