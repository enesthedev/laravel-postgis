<?php

namespace MStaack\LaravelPostgis\Tests;

use MStaack\LaravelPostgis\DatabaseServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [DatabaseServiceProvider::class];
    }
}
