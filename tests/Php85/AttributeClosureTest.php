<?php

namespace Orchestra\Testbench\Tests\Php85;

use Orchestra\Testbench\Attributes\Define;
use Orchestra\Testbench\Attributes\DefineDatabase;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Orchestra\Testbench\Attributes\DefineRoute;
use Orchestra\Testbench\Attributes\ResolvesLaravel;
use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\Attributes\Test;

#[RequiresPhp('>= 8.5.0')]
#[DefineEnvironment(static function ($app) {
    $app['config']->set('testbench.class', 'testbench');
})]
class AttributeClosureTest extends TestCase
{
    #[Test]
    public function it_can_define_environment_using_class_closure()
    {
        $this->assertSame('testbench', config('testbench.class'));
    }

    #[Test]
    #[DefineEnvironment(static function ($app) {
        $app['config']->set('testbench.method', 'testbench');
    })]
    public function it_can_define_environment_using_closure()
    {
        $this->assertSame('testbench', config('testbench.method'));
    }

    #[Test]
    #[Define('env', static function ($app) {
        $app['config']->set('testbench.define', 'testbench');
    })]
    public function it_can_define_environment_using_define_closure()
    {
        $this->assertSame('testbench', config('testbench.define'));
    }

    #[Test]
    #[DefineEnvironment('stringConfig')]
    #[DefineEnvironment(static function ($app) {
        $app['config']->set('testbench.closure', 'testbench');
    })]
    public function it_can_mix_method_name_and_closure()
    {
        $this->assertSame('testbench', config('testbench.string'));
        $this->assertSame('testbench', config('testbench.closure'));
    }

    #[Test]
    #[DefineEnvironment(self::firstClassCallableConfig(...))]
    public function it_can_define_environment_using_first_class_callable()
    {
        $this->assertSame('testbench', config('testbench.callable'));
    }

    #[Test]
    #[ResolvesLaravel(static function ($app) {
        $app->instance('testbench.resolved', true);
    })]
    public function it_can_resolve_laravel_using_closure()
    {
        $this->assertTrue($this->app->make('testbench.resolved'));
    }

    #[Test]
    #[DefineDatabase(static function ($app) {
        $app->instance('testbench.database', 'deferred');
    })]
    public function it_can_define_database_using_closure()
    {
        $this->assertSame('deferred', $this->app->make('testbench.database'));
    }

    #[Test]
    #[DefineDatabase(static function ($app) {
        $app->instance('testbench.database', 'eager');
    }, defer: false)]
    public function it_can_define_eager_database_using_closure()
    {
        $this->assertSame('eager', $this->app->make('testbench.database'));
    }

    #[Test]
    #[DefineRoute(static function ($router) {
        $router->get('/testbench-closure', static fn () => 'Hello from closure');
    })]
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
    public static function firstClassCallableConfig($app)
    {
        $app['config']->set('testbench.callable', 'testbench');
    }
}
