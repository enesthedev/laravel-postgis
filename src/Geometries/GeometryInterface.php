<?php

namespace MStaack\LaravelPostgis\Geometries;

use JsonSerializable;

interface GeometryInterface extends JsonSerializable
{
    public function toWKT();

    public static function fromWKT($wkt);

    public function __toString();

    public static function fromString($wktArgument);
}
