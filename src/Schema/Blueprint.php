<?php

namespace MStaack\LaravelPostgis\Schema;

use Enes\LaravelPostgres\Schema\Blueprint as PostgresBlueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Fluent;
use MStaack\LaravelPostgis\Exceptions\UnsupportedGeomtypeException;

class Blueprint extends PostgresBlueprint
{
    public function point(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('point', $column, $geomtype, $srid);
    }

    public function pointz(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('pointz', $column, $geomtype, $srid);
    }

    public function multipoint(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('multipoint', $column, $geomtype, $srid);
    }

    public function polygon(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('polygon', $column, $geomtype, $srid);
    }

    public function multipolygon(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('multipolygon', $column, $geomtype, $srid);
    }

    public function multipolygonz(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('multipolygonz', $column, $geomtype, $srid);
    }

    public function linestring(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('linestring', $column, $geomtype, $srid);
    }

    public function linestringz(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('linestringz', $column, $geomtype, $srid);
    }

    public function multilinestring(string $column, string $geomtype = 'GEOGRAPHY', int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('multilinestring', $column, $geomtype, $srid);
    }

    /**
     * Always a geometry column: the default for GeometryCollection values in PostgisTrait.
     */
    public function geometrycollection(string $column, int|string $srid = 4326): ColumnDefinition
    {
        return $this->spatialColumn('geometrycollection', $column, 'GEOMETRY', $srid);
    }

    public function enablePostgis(): Fluent
    {
        return $this->addCommand('enablePostgis');
    }

    public function enablePostgisIfNotExists(): Fluent
    {
        return $this->addCommand('enablePostgisIfNotExists');
    }

    public function disablePostgis(): Fluent
    {
        return $this->addCommand('disablePostgis');
    }

    public function disablePostgisIfExists(): Fluent
    {
        return $this->addCommand('disablePostgisIfExists');
    }

    private function spatialColumn(string $subtype, string $column, string $geomtype, int|string $srid): ColumnDefinition
    {
        return match (strtoupper($geomtype)) {
            'GEOGRAPHY' => $this->geography($column, $subtype, (int) $srid),
            'GEOMETRY' => $this->geometry($column, $subtype, (int) $srid),
            default => throw new UnsupportedGeomtypeException("Unsupported geometry type [{$geomtype}]: use GEOGRAPHY or GEOMETRY."),
        };
    }
}
