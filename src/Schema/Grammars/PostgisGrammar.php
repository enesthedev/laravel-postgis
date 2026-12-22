<?php

namespace MStaack\LaravelPostgis\Schema\Grammars;

use Enes\LaravelPostgres\Schema\PostgresGrammar;
use Illuminate\Support\Fluent;

class PostgisGrammar extends PostgresGrammar
{
    public function compileEnablePostgis(): string
    {
        return 'CREATE EXTENSION postgis';
    }

    public function compileEnablePostgisIfNotExists(): string
    {
        return 'CREATE EXTENSION IF NOT EXISTS postgis';
    }

    public function compileDisablePostgis(): string
    {
        return 'DROP EXTENSION postgis';
    }

    public function compileDisablePostgisIfExists(): string
    {
        return 'DROP EXTENSION IF EXISTS postgis';
    }

    protected function typeGeography(Fluent $column): string
    {
        return config('postgis.schema').'.'.parent::typeGeography($column);
    }

    protected function typeGeometry(Fluent $column): string
    {
        return config('postgis.schema').'.'.parent::typeGeometry($column);
    }
}
