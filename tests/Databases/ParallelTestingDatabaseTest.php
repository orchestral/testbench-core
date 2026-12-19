<?php

namespace Orchestra\Testbench\Tests\Databases;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Sidekick\UndefinedValue;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @group without-parallel
 */
#[Group('without-parallel')]
class ParallelTestingDatabaseTest extends TestCase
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

        $this->usesParallelTestingDatabase($app, 'file');
        $this->usesParallelTestingDatabase($app, 'testing');
    }

    /** @test */
    #[Test]
    public function it_uses_a_database_for_each_parallel_testing_process()
    {
        $this->assertSame("{$this->databasePath}_test_9999", config('database.connections.file.database'));
        $this->assertFileExists("{$this->databasePath}_test_9999");

        Schema::connection('file')->create('users', static function (Blueprint $table) {
            $table->id();
        });

        $this->assertTrue(Schema::connection('file')->hasTable('users'));
    }

    /** @test */
    #[Test]
    public function it_only_recreates_the_database_once_for_each_parallel_testing_process()
    {
        Schema::connection('file')->create('users', static function (Blueprint $table) {
            $table->id();
        });

        $this->refreshApplication();

        $this->assertSame("{$this->databasePath}_test_9999", config('database.connections.file.database'));
        $this->assertTrue(Schema::connection('file')->hasTable('users'));
    }

    /** @test */
    #[Test]
    public function it_ignores_in_memory_databases()
    {
        $this->assertSame(':memory:', config('database.connections.testing.database'));
    }
}
