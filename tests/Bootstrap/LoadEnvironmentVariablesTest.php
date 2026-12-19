<?php

namespace Orchestra\Testbench\Tests\Bootstrap;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Orchestra\Sidekick\Env;
use Orchestra\Testbench\Bootstrap\LoadEnvironmentVariables;
use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function Orchestra\Sidekick\Filesystem\join_paths;

class LoadEnvironmentVariablesTest extends TestCase
{
    /**
     * The temporary environment path.
     *
     * @var string
     */
    protected string $environmentPath;

    /** @var array<string, mixed> */
    protected array $originalServerVariables = [];

    /** {@inheritDoc} */
    #[\Override]
    protected function setUp(): void
    {
        $this->originalServerVariables = array_intersect_key($_SERVER, array_flip(['LARAVEL_PARALLEL_TESTING', 'TEST_TOKEN']));

        $this->environmentPath = join_paths(sys_get_temp_dir(), 'testbench-env-'.bin2hex(random_bytes(6)));

        (new Filesystem)->ensureDirectoryExists($this->environmentPath);

        parent::setUp();
    }

    /** {@inheritDoc} */
    #[\Override]
    protected function tearDown(): void
    {
        parent::tearDown();

        (new Filesystem)->deleteDirectory($this->environmentPath);

        unset($_SERVER['LARAVEL_PARALLEL_TESTING'], $_SERVER['TEST_TOKEN']);

        $_SERVER = array_merge($_SERVER, $this->originalServerVariables);
    }

    /** @test */
    #[Test]
    public function it_returns_null_when_no_environment_file_exists()
    {
        $this->assertNull(LoadEnvironmentVariables::resolveEnvironmentFile($this->environmentPath));

        $this->runInParallelTesting();

        $this->assertNull(LoadEnvironmentVariables::resolveEnvironmentFile($this->environmentPath));
    }

    /** @test */
    #[Test]
    public function it_resolves_the_environment_file_when_not_in_parallel_testing()
    {
        $this->runOutsideParallelTesting();

        $this->createEnvironmentFile('.env', 'TESTBENCH_ENV_SOURCE=plain');
        $this->createEnvironmentFile('.env_test_7', 'TESTBENCH_ENV_SOURCE=tokenized');

        $this->assertSame('.env', LoadEnvironmentVariables::resolveEnvironmentFile($this->environmentPath));
    }

    /** @test */
    #[Test]
    public function it_prefers_the_tokenized_environment_file_when_in_parallel_testing()
    {
        $this->runInParallelTesting();

        $this->createEnvironmentFile('.env', 'TESTBENCH_ENV_SOURCE=plain');
        $this->createEnvironmentFile('.env_test_7', 'TESTBENCH_ENV_SOURCE=tokenized');

        $this->assertSame('.env_test_7', LoadEnvironmentVariables::resolveEnvironmentFile($this->environmentPath));
    }

    /** @test */
    #[Test]
    public function it_falls_back_to_the_environment_file_when_in_parallel_testing()
    {
        $this->runInParallelTesting();

        $this->createEnvironmentFile('.env', 'TESTBENCH_ENV_SOURCE=plain');

        $this->assertSame('.env', LoadEnvironmentVariables::resolveEnvironmentFile($this->environmentPath));
    }

    /** @test */
    #[Test]
    public function it_loads_the_tokenized_environment_file_when_in_parallel_testing()
    {
        $this->runInParallelTesting();

        $key = $this->uniqueEnvironmentKey();

        $this->createEnvironmentFile('.env', "{$key}=plain");
        $this->createEnvironmentFile('.env_test_7', "{$key}=tokenized");

        $this->bootstrapEnvironment();

        $this->assertSame('tokenized', Env::get($key));

        $this->forgetEnvironmentKey($key);
    }

    /** @test */
    #[Test]
    public function it_loads_the_environment_file_when_tokenized_file_is_missing_in_parallel_testing()
    {
        $this->runInParallelTesting();

        $key = $this->uniqueEnvironmentKey();

        $this->createEnvironmentFile('.env', "{$key}=plain");

        $this->bootstrapEnvironment();

        $this->assertSame('plain', Env::get($key));

        $this->forgetEnvironmentKey($key);
    }

    /**
     * Bootstrap environment variables for a fresh application using the temporary environment path.
     *
     * @return void
     */
    protected function bootstrapEnvironment(): void
    {
        $app = new Application($this->environmentPath);

        (new LoadEnvironmentVariables)->bootstrap($app);
    }

    /**
     * Create an environment file in the temporary environment path.
     *
     * @param  string  $filename
     * @param  string  $content
     * @return void
     */
    protected function createEnvironmentFile(string $filename, string $content): void
    {
        file_put_contents(join_paths($this->environmentPath, $filename), $content.PHP_EOL);
    }

    /**
     * Simulate running inside a parallel testing process.
     *
     * @return void
     */
    protected function runInParallelTesting(): void
    {
        $_SERVER['LARAVEL_PARALLEL_TESTING'] = 1;
        $_SERVER['TEST_TOKEN'] = '7';
    }

    /**
     * Simulate running outside a parallel testing process.
     *
     * @return void
     */
    protected function runOutsideParallelTesting(): void
    {
        unset($_SERVER['LARAVEL_PARALLEL_TESTING'], $_SERVER['TEST_TOKEN']);
    }

    /**
     * Generate a unique environment variable name.
     *
     * @return string
     */
    protected function uniqueEnvironmentKey(): string
    {
        return 'TESTBENCH_ENV_SOURCE_'.strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Remove the environment variable from every source.
     *
     * @param  string  $key
     * @return void
     */
    protected function forgetEnvironmentKey(string $key): void
    {
        putenv($key);

        unset($_ENV[$key], $_SERVER[$key]);
    }
}
