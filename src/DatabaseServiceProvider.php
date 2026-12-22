<?php

namespace MStaack\LaravelPostgis;

use Enes\LaravelPostgres\LaravelPostgresServiceProvider;
use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/postgis.php', 'postgis');

        // laravel-postgres sets a pgsql resolver too. Registering it first makes its own
        // discovery a no-op, so the resolver below wins whatever the provider order.
        $this->app->register(LaravelPostgresServiceProvider::class);

        Connection::resolverFor('pgsql', fn ($connection, $database, $prefix, $config) => new PostgisConnection($connection, $database, $prefix, $config));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/postgis.php' => config_path('postgis.php')], 'postgis');

        $this->publishes([
            __DIR__.'/../database/migrations/enable_postgis.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_enable_postgis.php'),
        ], 'migrations');
    }
}
