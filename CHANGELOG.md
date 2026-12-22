# Changelog

All notable changes to `laravel-postgis` will be documented in this file.

## 4.0.0 - 2026-12-22

Support for Laravel 12 and 13. See "Upgrading" in the README.

### Changed

- PHP 8.3+, Laravel 12 or 13 and `enesthedev/laravel-postgres` 2.x.
- The Composer package is `enesthedev/laravel-postgis`. It conflicts with `mstaack/laravel-postgis`; the `MStaack\LaravelPostgis` namespace is unchanged.
- The driver is registered through Laravel's `Connection::resolverFor()` instead of replacing the `db` and `db.factory` bindings.
- `geometry()` and `geography()` are Laravel's own methods: `($column, $subtype = null, $srid)`.
- `geometrycollection($column, $srid = 4326)` adds a regular column, so modifiers such as `nullable()` work. `$dimensions` and `$typmod` are gone.
- `postgis.schema` also applies to `geometry()` and `geography()` columns.
- Geography columns accept an SRID other than 4326.
- The published migration is an anonymous class.
- `GeometryInterface` extends `JsonSerializable`.

### Added

- Tests against a real PostGIS server, on PHP 8.3, 8.4 and 8.5 with Laravel 12 and 13. PHPStan.

### Fixed

- The package referenced `laravel-postgres` classes that did not exist, so it could not load.
- Updating a `GeometryCollection` failed because it was sent as geography.
- `upsert()` accepts a single row, and geometries in its third argument.
- A model keeps its geometry objects when an insert fails.
- `insertPoint()` inserts at the given index instead of at the start.
- `Point::setAlt(null)` removes the altitude instead of setting it to 0.

### Removed

- `Connectors\ConnectionFactory`, the `$geometries` property of `PostgisTrait` and `PostgisGrammar::$allowed_geom_types`.
