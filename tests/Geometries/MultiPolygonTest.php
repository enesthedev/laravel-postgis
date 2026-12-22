<?php

namespace MStaack\LaravelPostgis\Tests\Geometries;

use MStaack\LaravelPostgis\Geometries\LineString;
use MStaack\LaravelPostgis\Geometries\MultiPolygon;
use MStaack\LaravelPostgis\Geometries\Point;
use MStaack\LaravelPostgis\Geometries\Polygon;
use MStaack\LaravelPostgis\Tests\TestCase;

class MultiPolygonTest extends TestCase
{
    /**
     * @var MultiPolygon
     */
    private $multiPolygon;

    private $multiPolygon3d;

    protected function setUp(): void
    {
        parent::setUp();

        $collection1 = new LineString(
            [
                new Point(1, 1),
                new Point(1, 2),
                new Point(2, 2),
                new Point(2, 1),
                new Point(1, 1),
            ]
        );

        $collection2 = new LineString(
            [
                new Point(10, 10),
                new Point(10, 20),
                new Point(20, 20),
                new Point(20, 10),
                new Point(10, 10),
            ]
        );

        $polygon1 = new Polygon([$collection1, $collection2]);

        $collection3 = new LineString(
            [
                new Point(100, 100),
                new Point(100, 200),
                new Point(200, 200),
                new Point(200, 100),
                new Point(100, 100),
            ]
        );

        $polygon2 = new Polygon([$collection3]);

        $this->multiPolygon = new MultiPolygon([$polygon1, $polygon2]);

        $collection1 = new LineString(
            [
                new Point(1, 1, 1),
                new Point(1, 2, 3),
                new Point(2, 2, 2),
                new Point(2, 1, 0),
                new Point(1, 1, 1),
            ]
        );

        $collection2 = new LineString(
            [
                new Point(10, 10, 10),
                new Point(10, 20, 30),
                new Point(20, 20, 20),
                new Point(20, 10, 0),
                new Point(10, 10, 10),
            ]
        );

        $polygon1 = new Polygon([$collection1, $collection2]);

        $collection3 = new LineString(
            [
                new Point(100, 100, 100),
                new Point(100, 200, 300),
                new Point(200, 200, 200),
                new Point(200, 100, 0),
                new Point(100, 100, 100),
            ]
        );

        $polygon2 = new Polygon([$collection3]);

        $this->multiPolygon3d = new MultiPolygon([$polygon1, $polygon2]);
    }

    public function test_from_wkt()
    {
        $wkt = 'MULTIPOLYGON(((1 1,2 1,2 2,1 2,1 1),(1 1,2 1,2 2,1 2,1 1)),((-1 -1,-1 -2,-2 -2,-2 -1,-1 -1)))';
        $polygon = MultiPolygon::fromWKT($wkt);

        $this->assertInstanceOf(MultiPolygon::class, $polygon);
        $this->assertEquals(2, $polygon->count());
        $this->assertEquals($wkt, $polygon->toWKT());
    }

    public function test_from_wk_t3d()
    {
        $wkt = 'MULTIPOLYGON Z(((1 1 1,2 1 3,2 2 2,1 2 0,1 1 1),(1 1 1,2 1 3,2 2 2,1 2 0,1 1)),((-1 -1 -1,-1 -2 -3,-2 -2 -2,-2 -1 0,-1 -1 -1)))';
        $polygon = MultiPolygon::fromWKT($wkt);

        $this->assertInstanceOf(MultiPolygon::class, $polygon);
        $this->assertEquals(2, $polygon->count());
        $this->assertEquals($wkt, $polygon->toWKT());
    }

    public function test_to_wkt()
    {
        $this->assertEquals(
            'MULTIPOLYGON(((1 1,2 1,2 2,1 2,1 1),(10 10,20 10,20 20,10 20,10 10)),((100 100,200 100,200 200,100 200,100 100)))',
            $this->multiPolygon->toWKT()
        );
    }

    public function test_to_wk_t3d()
    {
        $this->assertEquals(
            'MULTIPOLYGON Z(((1 1 1,2 1 3,2 2 2,1 2 0,1 1 1),(10 10 10,20 10 30,20 20 20,10 20 0,10 10 10)),((100 100 100,200 100 300,200 200 200,100 200 0,100 100 100)))',
            $this->multiPolygon3d->toWKT()
        );
    }

    public function test_get_polygons()
    {
        $polygon = MultiPolygon::fromWKT(
            'MULTIPOLYGON(((0 0,4 0,4 4,0 4,0 0),(1 1,2 1,2 2,1 2,1 1)), ((-1 -1,-1 -2,-2 -2,-2 -1,-1 -1)))'
        );

        $this->assertInstanceOf(Polygon::class, $polygon->getPolygons()[0]);
    }

    public function test_get_polygons3d()
    {
        $polygon = MultiPolygon::fromWKT(
            'MULTIPOLYGON Z(((0 0 0,4 0 0,4 4 4,0 4 0,0 0 0),(1 1 1,2 1 3,2 2 2,1 2 0,1 1 1)), ((-1 -1 -1,-1 -2 0,-2 -2 -2,-2 -1 -3,-1 -1 -1)))'
        );

        $this->assertInstanceOf(Polygon::class, $polygon->getPolygons()[0]);
    }

    public function test_issue12()
    {
        $polygon = MultiPolygon::fromWKT(
            'MULTIPOLYGON(((-80.214554 25.769598 0 0,-80.2147 25.774514 0 0,-80.212983 25.77456 0 0,-80.212977 25.773597 0 0,-80.211448 25.773655 0 0,-80.211498 25.774579 0 0,-80.209432 25.774665 0 0,-80.209392 25.773667 0 0,-80.204387 25.773834 0 0,-80.199383 25.774324 0 0,-80.197718 25.774031 0 0,-80.197757 25.774975 0 0,-80.193655 25.775108 0 0,-80.193623 25.774134 0 0,-80.191855 25.772551 0 0,-80.193442 25.76969 0 0,-80.192231 25.768345 0 0,-80.192879 25.758009 0 0,-80.196301 25.759985 0 0,-80.195608 25.76152 0 0,-80.198856 25.761454 0 0,-80.200646 25.763287 0 0,-80.20401 25.763164 0 0,-80.204023 25.76367 0 0,-80.205673 25.763141 0 0,-80.214326 25.762935 0 0,-80.214451 25.765883 0 0,-80.214539 25.768649 0 0,-80.216203 25.76858 0 0,-80.214554 25.769598 0 0)))'
        );

        $this->assertInstanceOf(MultiPolygon::class, $polygon);
    }

    public function test_issue123d()
    {
        $polygon = MultiPolygon::fromWKT(
            'MULTIPOLYGON Z(((-80.214554 25.769598 0 0,-80.2147 25.774514 0 0,-80.212983 25.77456 0 0,-80.212977 25.773597 0 0,-80.211448 25.773655 0 0,-80.211498 25.774579 0 0,-80.209432 25.774665 0 0,-80.209392 25.773667 0 0,-80.204387 25.773834 0 0,-80.199383 25.774324 0 0,-80.197718 25.774031 0 0,-80.197757 25.774975 0 0,-80.193655 25.775108 0 0,-80.193623 25.774134 0 0,-80.191855 25.772551 0 0,-80.193442 25.76969 0 0,-80.192231 25.768345 0 0,-80.192879 25.758009 0 0,-80.196301 25.759985 0 0,-80.195608 25.76152 0 0,-80.198856 25.761454 0 0,-80.200646 25.763287 0 0,-80.20401 25.763164 0 0,-80.204023 25.76367 0 0,-80.205673 25.763141 0 0,-80.214326 25.762935 0 0,-80.214451 25.765883 0 0,-80.214539 25.768649 0 0,-80.216203 25.76858 0 0,-80.214554 25.769598 0 0)))'
        );

        $this->assertInstanceOf(MultiPolygon::class, $polygon);
    }

    public function test_json_serialize()
    {
        $this->assertInstanceOf(\GeoJson\Geometry\MultiPolygon::class, $this->multiPolygon->jsonSerialize());
        $this->assertSame(
            '{"type":"MultiPolygon","coordinates":[[[[1,1],[2,1],[2,2],[1,2],[1,1]],[[10,10],[20,10],[20,20],[10,20],[10,10]]],[[[100,100],[200,100],[200,200],[100,200],[100,100]]]]}',
            json_encode($this->multiPolygon)
        );
    }

    public function test_json_serialize3d()
    {
        $this->assertInstanceOf(\GeoJson\Geometry\MultiPolygon::class, $this->multiPolygon3d->jsonSerialize());
        $this->assertSame(
            '{"type":"MultiPolygon","coordinates":[[[[1,1,1],[2,1,3],[2,2,2],[1,2,0],[1,1,1]],[[10,10,10],[20,10,30],[20,20,20],[10,20,0],[10,10,10]]],[[[100,100,100],[200,100,300],[200,200,200],[100,200,0],[100,100,100]]]]}',
            json_encode($this->multiPolygon3d)
        );
    }
}
