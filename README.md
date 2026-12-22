<h1 align="center">Laravel Postgis</h1>

<p align="center">
  PostGIS columns in Laravel migrations, geometry objects on Eloquent models.
</p>

<p align="center">
  <a href="#requirements">Requirements</a> ·
  <a href="#installation">Installation</a> ·
  <a href="#usage">Usage</a> ·
  <a href="#known-limitations">Known limitations</a> ·
  <a href="#upgrading">Upgrading</a> ·
  <a href="#development">Development</a> ·
  <a href="#credits">Credits</a>
</p>

Laravel Postgis extends Laravel's `pgsql` driver with [PostGIS](https://postgis.net) support. It continues `mstaack/laravel-postgis`, whose last release supports Laravel 10, and builds on [Laravel Postgres](https://github.com/enesthedev/laravel-postgres), so that package's column types and indexes are available too.

## Features

- **Spatial columns** in migrations: `point`, `polygon`, `linestring` and more, as geography or geometry with any SRID.
- **Geometry objects** on models: assign a `Point`, read a `Point` back.
- **GeoJSON** output when a model or geometry is serialized.
- **Migration helpers** to enable and disable the PostGIS extension.

## Requirements

| Dependency | Version |
|---|---|
| PHP | 8.3 or newer |
| Laravel | 12 or 13 |
| PostgreSQL | with the PostGIS extension available |

## Installation

```bash
composer require enesthedev/laravel-postgis
```

The service provider is discovered automatically and applies to every connection that uses the `pgsql` driver. It cannot be combined with another package that replaces the `pgsql` connection, other than Laravel Postgres.

Publish and run the migration that enables PostGIS:

```bash
php artisan vendor:publish --provider="MStaack\LaravelPostgis\DatabaseServiceProvider" --tag="migrations"
php artisan migrate
```

The database user needs permission to create extensions. Otherwise, have an administrator run `CREATE EXTENSION postgis;`.

## Usage

### Migrations

```php
use Illuminate\Support\Facades\Schema;
use MStaack\LaravelPostgis\Schema\Blueprint;

Schema::create('locations', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->point('position')->gist();               // geography(point, 4326)
    $table->polygon('area', 'GEOMETRY', 27700);      // geometry(polygon, 27700)
    $table->geometrycollection('shapes')->nullable();
});
```

| Blueprint method | Column |
|---|---|
| `point`, `pointz` | Point, with or without altitude |
| `multipoint` | MultiPoint |
| `linestring`, `linestringz` | LineString |
| `multilinestring` | MultiLineString |
| `polygon` | Polygon |
| `multipolygon`, `multipolygonz` | MultiPolygon |
| `geometrycollection($column, $srid = 4326)` | GeometryCollection, always a geometry column |

All except `geometrycollection` take `($column, $geomtype = 'GEOGRAPHY', $srid = 4326)`. Laravel's own `geometry($column, $subtype, $srid)` and `geography($column, $subtype, $srid)` work as well.

`Schema` also has `enablePostgis()`, `enablePostgisIfNotExists()`, `disablePostgis()` and `disablePostgisIfExists()`.

### Models

Add `PostgisTrait` and list the spatial columns in `$postgisFields`:

```php
use Illuminate\Database\Eloquent\Model;
use MStaack\LaravelPostgis\Eloquent\PostgisTrait;

class Location extends Model
{
    use PostgisTrait;

    protected $postgisFields = ['position', 'area', 'shapes'];

    // Only for columns that are not geography with SRID 4326.
    protected $postgisTypes = [
        'area' => ['geomtype' => 'geometry', 'srid' => 27700],
    ];
}
```

A `GeometryCollection` defaults to geometry with SRID 4326, matching `geometrycollection()`.

```php
use MStaack\LaravelPostgis\Geometries\LineString;
use MStaack\LaravelPostgis\Geometries\Point;
use MStaack\LaravelPostgis\Geometries\Polygon;

$location = new Location;
$location->name = 'Googleplex';
$location->position = new Point(37.422009, -122.084047);   // latitude, longitude
$location->area = new Polygon([new LineString([
    new Point(0, 0), new Point(0, 1), new Point(1, 1), new Point(0, 0),
])]);
$location->save();

Location::first()->position->getLat();     // 37.422009
Location::first()->toJson();               // "position": {"type": "Point", "coordinates": [-122.084047, 37.422009]}
```

`Point` takes latitude (y) first, then longitude (x) and an optional altitude. The other classes are `MultiPoint`, `MultiLineString`, `MultiPolygon` and `GeometryCollection`. Each has `toWKT()` and `fromWKT()`.

Query `update()` and `upsert()` accept geometry objects too.

### Configuration

```bash
php artisan vendor:publish --provider="MStaack\LaravelPostgis\DatabaseServiceProvider" --tag="postgis"
```

| Key | Default | Meaning |
|---|---|---|
| `schema` | `public` | Schema the PostGIS extension is installed in |
| `precision` | `6` | Decimals written for each coordinate |

## Known limitations

- Changing a geometry in place (`$location->position->setLat(50)`) is not detected as a change. Assign a new object.
- `Model::insert()` and `where()` bindings do not convert geometry objects. Pass `$geometry->toWKT()`, for example to `whereRaw('ST_DWithin(position, ST_GeogFromText(?), ?)', [...])`.
- Empty geometries, such as `POLYGON EMPTY`, cannot be read into objects.
- M values are dropped, and nested collections cannot be parsed from WKT.

## Upgrading

### From `mstaack/laravel-postgis`

Version 4 of this package follows `mstaack/laravel-postgis` 6. The namespace is the same:

```bash
composer remove mstaack/laravel-postgis --no-update
composer require enesthedev/laravel-postgis:^4.0 -W
```

Then apply the changes below.

### To 4.0

- PHP 8.3 and Laravel 12 are the minimum. Versions 3.2 to 3.4 of this repository could not load; skip them.
- `geometry()` and `geography()` now have Laravel's signature. Replace `geography('c', 'GEOGRAPHY', 4326)` with `geography('c')`.
- `geometrycollection()` takes only a column and an SRID.
- `point()` and `polygon()` create PostGIS columns. For PostgreSQL's native types, use `$table->addColumn('point', 'c')`.
- Remove `DatabaseServiceProvider` from your providers if you listed it by hand. Discovery handles it.

See the [changelog](CHANGELOG.md) for the full list.

## Development

The tests need a PostgreSQL server with PostGIS and an empty `laravel_postgis_test` database. **They drop every table in it.** Override the connection with `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD`.

```bash
composer install
composer test
composer analyse
composer format
```

## Credits

- [Enes Bayraktar](https://github.com/enesthedev)
- [Peter Haza](https://github.com/phaza), [Nicholas Barrett](https://github.com/njbarrett), [Max Matteo Staack](https://github.com/mstaack) and [mirzap](https://github.com/mirzap), authors of the original package

## License

The MIT License (MIT). See [LICENSE](LICENSE).
