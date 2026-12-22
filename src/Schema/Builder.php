<?php

namespace MStaack\LaravelPostgis\Schema;

use Closure;
use Enes\LaravelPostgres\Schema\Builder as PostgresBuilder;
use Illuminate\Container\Container;
use Illuminate\Database\Schema\Blueprint as BaseBlueprint;
use MStaack\LaravelPostgis\Schema\Grammars\PostgisGrammar;

/**
 * @property PostgisGrammar $grammar
 */
class Builder extends PostgresBuilder
{
    /**
     * @param  string  $table
     * @return BaseBlueprint
     */
    protected function createBlueprint($table, ?Closure $callback = null)
    {
        // A blueprint resolver or container binding set by the app keeps precedence.
        return isset($this->resolver) || Container::getInstance()->bound(BaseBlueprint::class)
            ? parent::createBlueprint($table, $callback)
            : new Blueprint($this->connection, $table, $callback);
    }

    /**
     * Enable postgis on this database.
     * Will create the extension in the database.
     *
     * @return bool
     */
    public function enablePostgis()
    {
        return $this->connection->statement(
            $this->grammar->compileEnablePostgis()
        );
    }

    /**
     * Enable postgis on this database.
     * Will create the extension in the database if it doesn't already exist.
     *
     * @return bool
     */
    public function enablePostgisIfNotExists()
    {
        return $this->connection->statement(
            $this->grammar->compileEnablePostgisIfNotExists()
        );
    }

    /**
     * Disable postgis on this database.
     * WIll drop the extension in the database.
     *
     * @return bool
     */
    public function disablePostgis()
    {
        return $this->connection->statement(
            $this->grammar->compileDisablePostgis()
        );
    }

    /**
     * Disable postgis on this database.
     * WIll drop the extension in the database if it exists.
     *
     * @return bool
     */
    public function disablePostgisIfExists()
    {
        return $this->connection->statement(
            $this->grammar->compileDisablePostgisIfExists()
        );
    }
}
