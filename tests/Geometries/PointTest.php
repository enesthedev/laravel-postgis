<?php

namespace MStaack\LaravelPostgis\Tests\Geometries;

use MStaack\LaravelPostgis\Geometries\Point;
use MStaack\LaravelPostgis\Tests\TestCase;

class PointTest extends TestCase
{
    public function test_from_wkt()
    {
        $point = Point::fromWKT('POINT(1 2)');

        $this->assertInstanceOf(Point::class, $point);
        $this->assertEquals(2, $point->getLat());
        $this->assertEquals(1, $point->getLng());
    }

    public function test_from_wk_t3d()
    {
        $point = Point::fromWKT('POINT(1 2 3)');

        $this->assertInstanceOf(Point::class, $point);
        $this->assertEquals(2, $point->getLat());
        $this->assertEquals(1, $point->getLng());
        $this->assertEquals(3, $point->getAlt());
    }

    public function test_to_wkt()
    {
        $point = new Point(1, 2);

        $this->assertEquals('POINT(2 1)', $point->toWKT());
    }

    public function test_to_wk_t3d()
    {
        $point = new Point(1, 2, 3);

        $this->assertEquals('POINT Z(2 1 3)', $point->toWKT());
    }

    public function test_getters_and_setters()
    {
        $point = new Point(1, 2);
        $this->assertSame(1.0, $point->getLat());
        $this->assertSame(2.0, $point->getLng());

        $point->setLat('3');
        $point->setLng('4');

        $this->assertSame(3.0, $point->getLat());
        $this->assertSame(4.0, $point->getLng());
    }

    public function test_getters_and_setters3d()
    {
        $point = new Point(1, 2, 3);
        $this->assertSame(1.0, $point->getLat());
        $this->assertSame(2.0, $point->getLng());
        $this->assertSame(3.0, $point->getAlt());

        $point->setLat('3');
        $point->setLng('4');
        $point->setAlt('5');

        $this->assertSame(3.0, $point->getLat());
        $this->assertSame(4.0, $point->getLng());
        $this->assertSame(5.0, $point->getAlt());
    }

    public function test_pair()
    {
        $point = Point::fromPair('1.5 2');

        $this->assertSame(1.5, $point->getLng());
        $this->assertSame(2.0, $point->getLat());

        $this->assertSame('1.5 2', $point->toPair());
    }

    public function test_pair3d()
    {
        $point = Point::fromPair('1.5 2 2.5');

        $this->assertSame(1.5, $point->getLng());
        $this->assertSame(2.0, $point->getLat());
        $this->assertSame(2.5, $point->getAlt());

        $this->assertSame('1.5 2 2.5', $point->toPair());
    }

    public function test_to_string()
    {
        $point = Point::fromString('1.3 2');

        $this->assertSame(1.3, $point->getLng());
        $this->assertSame(2.0, $point->getLat());

        $this->assertEquals('1.3 2', (string) $point);
    }

    public function test_to_string3d()
    {
        $point = Point::fromString('1.3 2 2.3');

        $this->assertSame(1.3, $point->getLng());
        $this->assertSame(2.0, $point->getLat());
        $this->assertSame(2.3, $point->getAlt());

        $this->assertEquals('1.3 2 2.3', (string) $point);
    }

    public function test_json_serialize()
    {
        $point = new Point(1.2, 3.4);

        $this->assertInstanceOf(\GeoJson\Geometry\Point::class, $point->jsonSerialize());
        $this->assertSame('{"type":"Point","coordinates":[3.4,1.2]}', json_encode($point));
    }

    public function test_json_serialize3d()
    {
        $point = new Point(1.2, 3.4, 5.6);

        $this->assertInstanceOf(\GeoJson\Geometry\Point::class, $point->jsonSerialize());
        $this->assertSame('{"type":"Point","coordinates":[3.4,1.2,5.6]}', json_encode($point));
    }

    public function test_point_precision_default()
    {
        $point = new Point(-37.8745505, 144.9102885, 12.38);

        $this->assertSame('144.910289 -37.87455 12.38', $point->toPair());

    }

    public function test_point_precision10()
    {
        $point = new Point(-37.87455051578, 144.91028850798, 7.38257341563);
        $point->setPrecision(10);

        $this->assertSame('144.910288508 -37.8745505158 7.3825734156', $point->toPair());
    }
}
