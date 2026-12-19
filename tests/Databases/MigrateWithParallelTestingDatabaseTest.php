<?php

namespace Orchestra\Testbench\Tests\Databases;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Sidekick\UndefinedValue;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @group without-parallel
 */
#[Group('without-parallel')]
class MigrateWithParallelTestingDatabaseTest extends TestCase
{
    /**
     * The original parallel testing state.
     *
     * @var array<string, mixed>
     */
    protected array $originalParallelTestingState = [];

    /**
     * The SQLite database file used by the tests.
     */
    protected ?string $databasePath = null;

    /** {@inheritDoc} */
    #[\Override]
    protected function setUp(): void
    {
        $this->originalParallelTestingState = [
            'LARAVEL_PARALLEL_TESTING' => $_SERVER['LARAVEL_PARALLEL_TESTING'] ?? new UndefinedValue,
            'TEST_TOKEN' => $_SERVER['TEST_TOKEN'] ?? new UndefinedValue,
        ];

        $_SERVER['LARAVEL_PARALLEL_TESTING'] = 1;
        $_SERVER['TEST_TOKEN'] = '9999';

        $this->databasePath = tempnam(sys_get_temp_dir(), 'testbench');

        static::$parallelTestingDatabases = [];

        parent::setUp();
    }

    /** {@inheritDoc} */
    #[\Override]
    protected function tearDown(): void
    {
        parent::tearDown();

        foreach ([$this->databasePath, "{$this->databasePath}_test_9999"] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        static::$parallelTestingDatabases = [];

        foreach (['LARAVEL_PARALLEL_TESTING', 'TEST_TOKEN'] as $key) {
            if ($this->originalParallelTestingState[$key] instanceof UndefinedValue) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $this->originalParallelTestingState[$key];
            }
        }
    }

    /** {@inheritDoc} */
    #[\Override]
    protected function defineEnvironment($app)
    {
        $app['config']->set('database.connections.file', [
            'driver' => 'sqlite',
            'database' => $this->databasePath,
            'prefix' => '',
        ]);
    }

    /** {@inheritDoc} */
    #[\Override]
    protected function defineDatabaseMigrations()
    {
        // Already switched by an explicit call, which the automatic one must not switch again.
        $this->usesParallelTestingDatabase($this->app, 'file');

        $this->loadMigrationsFrom([
            '--database' => 'file',
            '--path' => realpath(__DIR__.'/../../workbench/database/migrations'),
        ]);
    }

    /** @test */
    #[Test]
    public function it_migrates_a_database_for_each_parallel_testing_process()
    {
        $this->assertSame("{$this->databasePath}_test_9999", config('database.connections.file.database'));

        $this->assertSame('crynobone@gmail.com', DB::connection('file')->table('testbench_users')->value('email'));
    }

    /** @test */
    #[Test]
    public function it_leaves_the_original_database_untouched()
    {
        config(['database.connections.original' => [
            'driver' => 'sqlite',
            'database' => $this->databasePath,
            'prefix' => '',
        ]]);

        $this->assertFalse(Schema::connection('original')->hasTable('testbench_users'));
    }
}
