<?php

namespace Orchestra\Testbench\Tests;

use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\Contracts\TestCase as TestCaseContract;
use Orchestra\Testbench\Foundation\Application as Testbench;
use Orchestra\Testbench\Foundation\Env;
use Orchestra\Testbench\PHPUnit\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function Orchestra\Testbench\container;

class TestCaseTest extends TestCase
{
    /** {@inheritDoc} */
    #[\Override]
    protected function tearDown(): void
    {
        Testbench::flushState($this);

        parent::tearDown();
    }

    #[Test]
    public function it_can_create_the_testcase()
    {
        $methodName = $this->name();

        $testbench = new class($methodName) extends \Orchestra\Testbench\TestCase
        {
            //
        };

        try {
            $app = $testbench->createApplication();

            $this->assertInstanceOf(Application::class, $app);
            $this->assertEquals('UTC', date_default_timezone_get());
            $this->assertEquals('testing', $app['env']);
            $this->assertSame('testing', $app->environment());
            $this->assertTrue($app->runningUnitTests());
            $this->assertInstanceOf(ConfigRepository::class, $app['config']);

            $this->assertInstanceOf(TestCaseContract::class, $testbench);
            $this->assertTrue($testbench->isRunningTestCase());
            $this->assertFalse($testbench->isRunningTestCaseUsingPest());

            $app->terminate();
        } finally {
            // The anonymous test case shares the static caches of `Orchestra\Testbench\TestCase` (such as the
            // cached trait uses), and PHPUnit never runs its class teardown, so flush them here to avoid
            // leaking into the next test case running in the same process (e.g. a parallel testing worker).
            $testbench::tearDownAfterClass();
        }
    }

    #[Test]
    public function it_can_create_a_container()
    {
        $container = container();

        $app = $container->createApplication();

        $environment = Env::has('TESTBENCH_PACKAGE_TESTER') ? 'testing' : 'workbench';

        $this->assertInstanceOf(Application::class, $app);
        $this->assertEquals('UTC', date_default_timezone_get());
        $this->assertEquals($environment, $app['env']);
        $this->assertSame($environment, $app->environment());
        $this->assertSame(Env::has('TESTBENCH_PACKAGE_TESTER'), $app->runningUnitTests());
        $this->assertInstanceOf(ConfigRepository::class, $app['config']);

        $this->assertFalse($container->isRunningTestCase());
        $this->assertFalse($container->isRunningTestCaseUsingPest());

        $app->terminate();
    }
}
