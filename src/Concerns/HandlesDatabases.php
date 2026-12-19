<?php

namespace Orchestra\Testbench\Concerns;

use Closure;
use Illuminate\Database\Events\DatabaseRefreshed;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\ParallelTesting;
use Orchestra\Testbench\Attributes\DefineDatabase;
use Orchestra\Testbench\Attributes\RequiresDatabase;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\Features\TestingFeature;

use function Orchestra\Testbench\in_parallel_testing;
use function Orchestra\Testbench\laravel_or_fail;
use function Orchestra\Testbench\tokenize_for_parallel_testing;

/**
 * @internal
 */
trait HandlesDatabases
{
    /**
     * The parallel testing databases created by the current process.
     *
     * @var array<string, true>
     */
    protected static array $parallelTestingDatabases = [];

    /**
     * Setup database requirements.
     *
     * @internal
     *
     * @param  \Closure():void  $callback
     */
    protected function setUpDatabaseRequirements(Closure $callback): void
    {
        $app = laravel_or_fail($this->app);

        TestingFeature::run(
            testCase: $this,
            attribute: fn () => $this->parseTestMethodAttributes($app, RequiresDatabase::class),
        );

        $app['events']->listen(DatabaseRefreshed::class, function () {
            $this->defineDatabaseMigrationsAfterDatabaseRefreshed();
        });

        if (static::usesTestingConcern(WithLaravelMigrations::class)) {
            $this->setUpWithLaravelMigrations(); /** @phpstan-ignore method.notFound */
        }

        TestingFeature::run(
            testCase: $this,
            attribute: fn () => $this->parseTestMethodAttributes($app, WithMigration::class),
        );

        $attributeCallbacks = TestingFeature::run(
            testCase: $this,
            default: function () {
                $this->defineDatabaseMigrations();
                $this->beforeApplicationDestroyed(fn () => $this->destroyDatabaseMigrations());
            },
            annotation: fn () => $this->parseTestMethodAnnotations($app, 'define-db'),
            attribute: fn () => $this->parseTestMethodAttributes($app, DefineDatabase::class),
            pest: function () {
                $this->defineDatabaseMigrationsUsingPest(); /** @phpstan-ignore method.notFound */
                $this->beforeApplicationDestroyed(fn () => $this->destroyDatabaseMigrationsUsingPest()); /** @phpstan-ignore method.notFound */
            },
        )->get('attribute');

        $callback();

        $attributeCallbacks->handle();

        TestingFeature::run(
            testCase: $this,
            default: fn () => $this->defineDatabaseSeeders(),
            pest: fn () => $this->defineDatabaseSeedersUsingPest(), /** @phpstan-ignore method.notFound */
        );
    }

    /**
     * Determine if using in-memory SQLite database connection
     *
     * @api
     *
     * @param  string|null  $connection
     * @return bool
     */
    protected function usesSqliteInMemoryDatabaseConnection(?string $connection = null): bool
    {
        $app = laravel_or_fail($this->app);

        /** @var \Illuminate\Contracts\Config\Repository $config */
        $config = $app->make('config');

        /** @var string $connection */
        $connection ??= $config->get('database.default');

        /** @var array{driver: string, database: string}|null $database */
        $database = $config->get("database.connections.{$connection}");

        if (\is_null($database) || $database['driver'] !== 'sqlite') {
            return false;
        }

        return $database['database'] == ':memory:'
            || str_contains($database['database'], '?mode=memory')
            || str_contains($database['database'], '&mode=memory');
    }

    /**
     * Use a separate database for each parallel testing process on the given connection.
     *
     * Laravel's parallel testing only does this for the default connection, and only for tests using
     * `RefreshDatabase`, `DatabaseMigrations`, `DatabaseTransactions` or `DatabaseTruncation`. It is called
     * automatically by `loadMigrationsFrom()`; call it from `defineEnvironment()` for tests that build their
     * schema another way. The database is dropped and recreated the first time the current process uses it.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @param  string|null  $connection
     * @return void
     */
    protected function usesParallelTestingDatabase($app, ?string $connection = null): void
    {
        if (! in_parallel_testing() || ParallelTesting::option('without_databases')) {
            return;
        }

        /** @var \Illuminate\Contracts\Config\Repository $config */
        $config = $app->make('config');

        /** @var string $default */
        $default = $config->get('database.default');

        $connection ??= $default;

        // Laravel's parallel testing already switches the default connection for these tests.
        if ($connection === $default) {
            foreach ([RefreshDatabase::class, DatabaseMigrations::class, DatabaseTransactions::class, DatabaseTruncation::class] as $trait) {
                if (static::usesTestingConcern($trait)) {
                    return;
                }
            }
        }

        /** @var string|null $database */
        $database = $config->get("database.connections.{$connection}.database");

        $suffix = tokenize_for_parallel_testing('');

        if (empty($database) || $database === ':memory:' || str_ends_with($database, $suffix)) {
            return;
        }

        $testDatabase = tokenize_for_parallel_testing($database);

        /** @var \Illuminate\Database\DatabaseManager $db */
        $db = $app->make('db');

        if (! isset(static::$parallelTestingDatabases[$testDatabase])) {
            $schema = $db->connection($connection)->getSchemaBuilder();

            $schema->dropDatabaseIfExists($testDatabase);
            $schema->createDatabase($testDatabase);

            static::$parallelTestingDatabases[$testDatabase] = true;
        }

        $db->purge($connection);

        $config->set("database.connections.{$connection}.database", $testDatabase);

        /** @var string|null $url */
        $url = $config->get("database.connections.{$connection}.url");

        if (! empty($url)) {
            $config->set(
                "database.connections.{$connection}.url",
                preg_replace('/^(.*)(\/[\w-]*)(\??.*)$/', "$1/{$testDatabase}$3", $url),
            );
        }
    }

    /**
     * Define database migrations.
     *
     * @api
     *
     * @return void
     */
    protected function defineDatabaseMigrations()
    {
        // Define database migrations.
    }

    /**
     * Define database migrations after database refreshed.
     *
     * @api
     *
     * @return void
     */
    protected function defineDatabaseMigrationsAfterDatabaseRefreshed()
    {
        // Define database migrations after database refreshed.
    }

    /**
     * Destroy database migrations.
     *
     * @api
     *
     * @return void
     */
    protected function destroyDatabaseMigrations()
    {
        // Destroy database migrations.
    }

    /**
     * Define database seeders.
     *
     * @api
     *
     * @return void
     */
    protected function defineDatabaseSeeders()
    {
        // Define database seeders.
    }
}
