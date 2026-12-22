<?php

use Enes\LaravelPostgres\LaravelPostgresServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use MStaack\LaravelPostgis\DatabaseServiceProvider;
use MStaack\LaravelPostgis\Eloquent\PostgisTrait;
use MStaack\LaravelPostgis\Exceptions\UnsupportedGeomtypeException;
use MStaack\LaravelPostgis\Geometries\GeometryCollection;
use MStaack\LaravelPostgis\Geometries\LineString;
use MStaack\LaravelPostgis\Geometries\MultiLineString;
use MStaack\LaravelPostgis\Geometries\MultiPoint;
use MStaack\LaravelPostgis\Geometries\MultiPolygon;
use MStaack\LaravelPostgis\Geometries\Point;
use MStaack\LaravelPostgis\Geometries\Polygon;
use MStaack\LaravelPostgis\PostgisConnection;
use MStaack\LaravelPostgis\Schema\Blueprint;

class Place extends Model
{
    use PostgisTrait;

    public $timestamps = false;

    protected $guarded = [];

    protected $postgisFields = ['location', 'mercator', 'shape', 'shapes', 'nad83'];

    protected $postgisTypes = ['mercator' => ['geomtype' => 'geometry', 'srid' => 3857], 'nad83' => ['geomtype' => 'geography', 'srid' => 4269]];
}

beforeEach(function () {
    Schema::dropAllTables();
    Schema::enablePostgisIfNotExists();
    Schema::create('places', function (Blueprint $table) {
        $table->id();
        $table->string('name')->unique();
        $table->geography('location')->nullable();
        $table->point('mercator', 'GEOMETRY', 3857)->nullable();
        $table->point('nad83', 'GEOGRAPHY', 4269)->nullable();
        $table->geography('shape')->nullable();
        $table->geometrycollection('shapes')->nullable();
    });
});

function square(int $offset = 0): Polygon
{
    return new Polygon([new LineString([
        new Point($offset, $offset), new Point($offset, $offset + 1), new Point($offset + 1, $offset + 1), new Point($offset, $offset),
    ])]);
}

it('creates spatial columns', function (string $method, array $arguments, string $type) {
    Schema::create('spatial', fn (Blueprint $table) => $table->{$method}('col', ...$arguments));

    expect(strtolower(Schema::getColumns('spatial')[0]['type']))->toBe($type);
})->with([
    ['point', [], 'geography(point,4326)'],
    ['point', ['GEOMETRY', '27700'], 'geometry(point,27700)'],
    ['point', ['GEOGRAPHY', 4269], 'geography(point,4269)'],
    ['pointz', [], 'geography(pointz,4326)'],
    ['multipoint', [], 'geography(multipoint,4326)'],
    ['linestring', [], 'geography(linestring,4326)'],
    ['linestringz', [], 'geography(linestringz,4326)'],
    ['multilinestring', [], 'geography(multilinestring,4326)'],
    ['polygon', [], 'geography(polygon,4326)'],
    ['multipolygon', [], 'geography(multipolygon,4326)'],
    ['multipolygonz', [], 'geography(multipolygonz,4326)'],
    ['geometrycollection', [], 'geometry(geometrycollection,4326)'],
    ['geometry', ['point', 27700], 'geometry(point,27700)'],
    ['geography', ['point'], 'geography(point,4326)'],
]);

it('rejects an unknown geometry type', function () {
    Schema::create('spatial', fn (Blueprint $table) => $table->point('col', 'nope'));
})->throws(UnsupportedGeomtypeException::class);

it('uses the configured schema', function () {
    config(['postgis.schema' => 'missing']);

    Schema::create('spatial', fn (Blueprint $table) => $table->geometry('col'));
})->throws(QueryException::class, 'schema "missing" does not exist');

it('stores and reads geometries', function (string $column, object $geometry) {
    $place = Place::create(['name' => 'a', $column => $geometry]);

    expect($place->{$column})->toBe($geometry)
        ->and($place->isDirty())->toBeFalse()
        ->and(Place::first()->{$column})->toEqual($geometry);
})->with([
    'point' => ['location', fn () => new Point(1.5, 2.5)],
    'point z' => ['location', fn () => new Point(1, 2, 3)],
    'geometry with a custom srid' => ['mercator', fn () => new Point(100, 200)],
    'geography with a custom srid' => ['nad83', fn () => new Point(1, 2)],
    'linestring' => ['shape', fn () => new LineString([new Point(0, 0), new Point(1, 1)])],
    'polygon' => ['shape', fn () => square()],
    'multipoint' => ['shape', fn () => new MultiPoint([new Point(0, 0), new Point(1, 1)])],
    'multilinestring' => ['shape', fn () => new MultiLineString([new LineString([new Point(0, 0), new Point(1, 1)])])],
    'multipolygon' => ['shape', fn () => new MultiPolygon([square(), square(5)])],
    'geometry collection' => ['shapes', fn () => new GeometryCollection([new Point(1, 2), square()])],
]);

it('updates geometries', function () {
    $place = Place::create(['name' => 'a']);
    $place->location = new Point(3, 4);
    $place->mercator = new Point(5, 6);
    $place->shapes = new GeometryCollection([new Point(1, 2)]);
    $place->save();

    expect($place->fresh()->location)->toEqual(new Point(3, 4))
        ->and($place->fresh()->mercator)->toEqual(new Point(5, 6))
        ->and($place->fresh()->shapes)->toEqual(new GeometryCollection([new Point(1, 2)]));

    Place::where('name', 'a')->update(['location' => new Point(7, 8)]);

    expect($place->fresh()->location)->toEqual(new Point(7, 8));
});

it('upserts one row, many rows and explicit update values', function () {
    Place::upsert(['name' => 'a', 'location' => new Point(1, 1)], 'name');
    Place::upsert([['name' => 'a', 'location' => new Point(2, 2)], ['name' => 'b', 'location' => new Point(3, 3)]], 'name');

    expect(Place::orderBy('name')->get()->pluck('location')->all())->toEqual([new Point(2, 2), new Point(3, 3)]);

    Place::upsert([['name' => 'a', 'location' => new Point(0, 0)]], 'name', ['location' => new Point(9, 9)]);

    expect(Place::firstWhere('name', 'a')->location)->toEqual(new Point(9, 9));
});

it('keeps the geometry object when an insert fails', function () {
    Place::create(['name' => 'a']);
    $place = new Place(['name' => 'a', 'location' => $point = new Point(1, 2)]);

    expect(fn () => $place->save())->toThrow(QueryException::class)
        ->and($place->location)->toBe($point);
});

it('serializes to GeoJSON', function () {
    Place::create(['name' => 'a', 'location' => new Point(1, 2)]);

    expect(json_decode(Place::first()->toJson(), true)['location'])->toBe(['type' => 'Point', 'coordinates' => [2, 1]]);
});

it('wins over laravel-postgres in either provider order', function (array $providers) {
    $app = new Application;
    $app->instance('config', new Repository);
    array_map($app->register(...), $providers);

    expect(Connection::getResolver('pgsql')(null, '', '', []))->toBeInstanceOf(PostgisConnection::class);
    Container::setInstance($this->app);
})->with([
    [[DatabaseServiceProvider::class, LaravelPostgresServiceProvider::class]],
    [[LaravelPostgresServiceProvider::class, DatabaseServiceProvider::class]],
]);

it('ships a working migration', function () {
    $migration = File::getRequire(__DIR__.'/../database/migrations/enable_postgis.php.stub');
    $installed = fn () => DB::table('pg_extension')->where('extname', 'postgis')->exists();

    Schema::dropAllTables();
    // The postgis Docker image installs these, and they depend on postgis.
    DB::statement('drop extension if exists postgis_tiger_geocoder, postgis_topology');
    $migration->down();
    expect($installed())->toBeFalse();

    $migration->up();
    expect($installed())->toBeTrue();
});

it('inserts a point at the given index and clears the altitude', function () {
    $line = new LineString([new Point(0, 0), new Point(2, 2)]);
    $line->insertPoint(1, new Point(1, 1));
    $point = new Point(1, 2, 3);
    $point->setAlt(null);

    expect((string) $line)->toBe('0 0,1 1,2 2')->and($point->is3d())->toBeFalse();
});

it('runs the README examples', function () {
    Schema::create('locations', function (Blueprint $table) {
        $table->point('position')->gist();
        $table->polygon('area', 'GEOMETRY', 27700);
        $table->addColumn('point', 'native');
    });

    expect(collect(Schema::getIndexes('locations'))->pluck('type')->all())->toBe(['gist'])
        ->and(Schema::getColumnType('locations', 'native'))->toBe('point');

    Place::create(['name' => 'a', 'location' => new Point(1, 2)]);
    $near = Place::whereRaw('ST_DWithin(location, ST_GeogFromText(?), ?)', [(new Point(1, 2))->toWKT(), 10]);

    expect($near->count())->toBe(1);
});
