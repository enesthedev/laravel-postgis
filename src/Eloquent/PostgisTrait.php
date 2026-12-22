<?php

namespace MStaack\LaravelPostgis\Eloquent;

use Illuminate\Support\Arr;
use MStaack\LaravelPostgis\Exceptions\PostgisFieldsNotDefinedException;
use MStaack\LaravelPostgis\Exceptions\PostgisTypesMalformedException;
use MStaack\LaravelPostgis\Exceptions\UnsupportedGeomtypeException;
use MStaack\LaravelPostgis\Geometries\Geometry;
use MStaack\LaravelPostgis\Geometries\GeometryCollection;
use MStaack\LaravelPostgis\Geometries\GeometryInterface;

trait PostgisTrait
{
    /**
     * Create a new Eloquent query builder for the model.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @return Builder
     */
    public function newEloquentBuilder($query)
    {
        return new Builder($query);
    }

    protected function geogFromText(GeometryInterface $geometry, $srid = 4326)
    {
        return $this->getConnection()->raw(sprintf("%s.ST_GeogFromText('SRID=%d;%s')",
            config('postgis.schema'), $srid, $geometry->toWKT()));
    }

    protected function geomFromText(GeometryInterface $geometry, $srid = 4326)
    {
        return $this->getConnection()->raw(sprintf("%s.ST_GeomFromText('%s', '%d')",
            config('postgis.schema'), $geometry->toWKT(), $srid));
    }

    public function asWKT(GeometryInterface $geometry, $attrs)
    {
        switch (strtoupper($attrs['geomtype'])) {
            case 'GEOMETRY':
                return $this->geomFromText($geometry, $attrs['srid']);
            case 'GEOGRAPHY':
            default:
                return $this->geogFromText($geometry, $attrs['srid']);
        }
    }

    /**
     * Insert a converted copy, so the model itself keeps its geometry objects.
     */
    protected function getAttributesForInsert()
    {
        return $this->convertGeometries(parent::getAttributesForInsert());
    }

    /**
     * Replace the geometry objects in a column => value array with PostGIS expressions.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public function convertGeometries(array $values): array
    {
        foreach ($values as $key => $value) {
            if ($value instanceof GeometryInterface) {
                $values[$key] = $this->asWKT($value, $this->getPostgisType($key, $value));
            }
        }

        return $values;
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        $pgfields = $this->getPostgisFields();

        foreach ($attributes as $attribute => &$value) {
            if (in_array($attribute, $pgfields) && is_string($value) && strlen($value) >= 15) {
                $value = Geometry::fromWKB($value);
            }
        }

        return parent::setRawAttributes($attributes, $sync);
    }

    public function getPostgisType($key, ?GeometryInterface $geometry = null)
    {
        $default = [
            // geometrycollection() creates a geometry column, the other helpers default to geography.
            'geomtype' => $geometry instanceof GeometryCollection ? 'geometry' : 'geography',
            'srid' => 4326,
        ];

        if (property_exists($this, 'postgisTypes')) {
            if (Arr::isAssoc($this->postgisTypes)) {
                if (! array_key_exists($key, $this->postgisTypes)) {
                    return $default;
                }
                $column = $this->postgisTypes[$key];
                if (isset($column['geomtype']) && in_array(strtoupper($column['geomtype']), ['GEOGRAPHY', 'GEOMETRY'], true)) {
                    return $column + ['srid' => 4326];
                } else {
                    throw new UnsupportedGeomtypeException('Unsupported GeometryType in $postgisTypes for key '.$key.' in '.__CLASS__);
                }
            } else {
                throw new PostgisTypesMalformedException('$postgisTypes in '.__CLASS__.' has to be an assoc array');
            }
        }

        // Return default geography if postgisTypes does not exist (for backward compatibility)
        return $default;
    }

    public function getPostgisFields()
    {
        if (property_exists($this, 'postgisFields')) {
            return Arr::isAssoc($this->postgisFields) ? // Is the array associative?
                array_keys($this->postgisFields) : // Returns just the keys to preserve compatibility with previous versions
                $this->postgisFields; // Returns the non-associative array that doesn't define the geometry type.
        } else {
            throw new PostgisFieldsNotDefinedException(__CLASS__.' has to define $postgisFields');
        }

    }
}
