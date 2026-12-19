<?php

namespace Orchestra\Testbench\Tests\Attributes;

use Attribute;
use Closure;
use Orchestra\Testbench\Attributes\Define;
use Orchestra\Testbench\Attributes\DefineDatabase;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Orchestra\Testbench\Attributes\DefineRoute;
use Orchestra\Testbench\Attributes\ResolvesLaravel;
use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;

#[DefineEnvironment('stringConfig')]
class UsesTestingFeaturesWithClosureTest extends TestCase
{
    /**
     * @beforeClass
     */
    #[BeforeClass]
    public static function defineTestingFeatures()
    {
        static::usesTestingFeature(new DefineEnvironment(static function ($app) {
            $app['config']->set('testbench.closure', 'testbench');
        }));

        static::usesTestingFeature(new Define('env', static function ($app) {
            $app['config']->set('testbench.define', 'testbench');
        }));

        static::usesTestingFeature(new DefineEnvironment(Closure::fromCallable([static::class, 'callableConfig'])));

        static::usesTestingFeature(new ResolvesLaravel(static function ($app) {
            $app->instance('testbench.resolved', true);
        }));
    }

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        static::usesTestingFeature(new DefineDatabase(static function ($app) {
            $app->instance('testbench.database', 'deferred');
        }), Attribute::TARGET_METHOD);

        static::usesTestingFeature(new DefineRoute(static function ($router) {
            $router->get('/testbench-closure', static fn () => 'Hello from closure');
        }), Attribute::TARGET_METHOD);

        parent::setUp();
    }

    /** @test */
    #[Test]
    public function it_can_define_environment_using_closure()
    {
        $this->assertSame('testbench', config('testbench.closure'));
        $this->assertSame('testbench', config('testbench.define'));
    }

    /** @test */
    #[Test]
    public function it_can_define_environment_using_callable()
    {
        $this->assertSame('testbench', config('testbench.callable'));
    }

    /** @test */
    #[Test]
    public function it_can_mix_method_name_and_closure()
    {
        $this->assertSame('testbench', config('testbench.string'));
        $this->assertSame('testbench', config('testbench.closure'));
    }

    /** @test */
    #[Test]
    public function it_can_resolve_laravel_using_closure()
    {
        $this->assertTrue($this->app->make('testbench.resolved'));
    }

    /** @test */
    #[Test]
    public function it_can_define_database_using_closure()
    {
        $this->assertSame('deferred', $this->app->make('testbench.database'));
    }

    /** @test */
    #[Test]
    public function it_can_define_route_using_closure()
    {
        $this->get('/testbench-closure')
            ->assertOk()
            ->assertSee('Hello from closure');
    }

    /**
     * Define environment setup.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function stringConfig($app)
    {
        $app['config']->set('testbench.string', 'testbench');
    }

    /**
     * Define environment setup.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    public static function callableConfig($app)
    {
        $app['config']->set('testbench.callable', 'testbench');
    }
}
