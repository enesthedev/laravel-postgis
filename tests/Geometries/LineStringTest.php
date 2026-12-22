<?php

namespace MStaack\LaravelPostgis\Tests\Geometries;

use MStaack\LaravelPostgis\Geometries\LineString;
use MStaack\LaravelPostgis\Geometries\Point;
use MStaack\LaravelPostgis\Tests\TestCase;

class LineStringTest extends TestCase
{
    private $points;

    private $points3d;

    protected function setUp(): void
    {
        parent::setUp();

        $this->points = [new Point(1, 1), new Point(2, 2), new Point(3, 3)];
        $this->points3d = [new Point(1, 1, 1), new Point(2, 2, 2), new Point(3, 3, 3)];
    }

    public function test_to_wkt()
    {
        $linestring = new LineString($this->points);

        $this->assertEquals('LINESTRING(1 1,2 2,3 3)', $linestring->toWKT());
    }

    public function test_to_wk_t3d()
    {
        $linestring = new LineString($this->points3d);

        $this->assertEquals('LINESTRING Z(1 1 1,2 2 2,3 3 3)', $linestring->toWKT());
    }

    public function test_from_wkt()
    {
        $linestring = LineString::fromWKT('LINESTRING(1 1, 2 2,3 3)');
        $this->assertInstanceOf(LineString::class, $linestring);

        $this->assertEquals(3, $linestring->count());
    }

    public function test_from_wk_t3d()
    {
        $linestring = LineString::fromWKT('LINESTRING Z(1 1 1, 2 2 2,3 3 3)');
        $this->assertInstanceOf(LineString::class, $linestring);

        $this->assertEquals(3, $linestring->count());
    }

    public function test_to_string()
    {
        $linestring = new LineString($this->points);

        $this->assertEquals('1 1,2 2,3 3', (string) $linestring);
    }

    public function test_to_string3d()
    {
        $linestring = new LineString($this->points3d);

        $this->assertEquals('1 1 1,2 2 2,3 3 3', (string) $linestring);
    }

    public function test_json_serialize()
    {
        $lineString = new LineString($this->points);

        $this->assertInstanceOf(\GeoJson\Geometry\LineString::class, $lineString->jsonSerialize());
        $this->assertSame('{"type":"LineString","coordinates":[[1,1],[2,2],[3,3]]}', json_encode($lineString));
    }

    public function test_json_serialize3d()
    {
        $lineString = new LineString($this->points3d);

        $this->assertInstanceOf(\GeoJson\Geometry\LineString::class, $lineString->jsonSerialize());
        $this->assertSame('{"type":"LineString","coordinates":[[1,1,1],[2,2,2],[3,3,3]]}', json_encode($lineString));
    }
}
