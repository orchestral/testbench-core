<?php

namespace Orchestra\Testbench\Tests\Integrations;

use Illuminate\Routing\Router;
use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Workbench\App\Http\Controllers\ExampleController;

class RouteTest extends TestCase
{
    /**
     * Define routes setup.
     *
     * @param  \Illuminate\Routing\Router  $router
     * @return void
     */
    protected function defineRoutes($router)
    {
        $router->domain('api.localhost')
            ->group(function (Router $router) {
                $router->get('hello', function () {
                    return 'hello from api';
                });
            });

        $router->get('hello', ['as' => 'hi', 'uses' => function () {
            return 'hello world';
        }]);

        $router->get('goodbye', function () {
            return 'goodbye world';
        })->name('bye');

        $router->group(['prefix' => 'boss'], function (Router $router) {
            $router->get('hello', ['as' => 'boss.hi', 'uses' => function () {
                return 'hello boss';
            }]);

            $router->get('goodbye', function () {
                return 'goodbye boss';
            })->name('boss.bye');
        });

        $router->resource('foo', ExampleController::class);
    }

    /** @test */
    #[Test]
    public function it_can_resolve_get_routes()
    {
        $crawler = $this->call('GET', 'hello');

        $this->assertEquals('hello world', $crawler->getContent());

        $crawler = $this->call('GET', 'goodbye');

        $this->assertEquals('goodbye world', $crawler->getContent());
    }

    /** @test */
    #[Test]
    public function it_can_resolve_get_routes_with_prefixes()
    {
        $crawler = $this->call('GET', 'boss/hello');

        $this->assertEquals('hello boss', $crawler->getContent());

        $crawler = $this->call('GET', 'boss/goodbye');

        $this->assertEquals('goodbye boss', $crawler->getContent());
    }

    /** @test */
    #[Test]
    public function it_can_resolve_resource_controller()
    {
        $response = $this->call('GET', 'foo');

        $response->assertStatus(200);
        $this->assertEquals('ExampleController@index', $response->getContent());
    }

    /** @test */
    #[Test]
    public function it_can_resolve_domain_route()
    {
        $response = $this->get('http://api.localhost/hello');

        $response->assertStatus(200);
        $this->assertEquals('hello from api', $response->getContent());
    }

    /** @test */
    #[Test]
    public function it_can_resolve_name_routes()
    {
        $this->app['router']->get('passthrough', function () {
            return route('bye');
        })->name('pass');

        $response = $this->call('GET', route('pass'));

        $response->assertStatus(200);
        $this->assertEquals('http://localhost/goodbye', $response->getContent());
    }

    /** @test */
    #[Test]
    public function it_can_handle_route_throwing_exception()
    {
        $this->app['router']->get('bad-route', function () {
            throw new \Exception('Route error!');
        })->name('bad');

        $response = $this->call('GET', route('bad'));

        $response->assertStatus(500);
    }
}
