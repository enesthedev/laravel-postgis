<?php

namespace MStaack\LaravelPostgis;

use Enes\LaravelPostgres\PostgresConnection;
use MStaack\LaravelPostgis\Schema\Builder;
use MStaack\LaravelPostgis\Schema\Grammars\PostgisGrammar;

class PostgisConnection extends PostgresConnection
{
    public function getSchemaBuilder(): Builder
    {
        if ($this->schemaGrammar === null) {
            $this->useDefaultSchemaGrammar();
        }

        return new Builder($this);
    }

    protected function getDefaultSchemaGrammar(): PostgisGrammar
    {
        return new PostgisGrammar($this);
    }
}
