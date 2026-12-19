<?php

namespace Orchestra\Testbench\Tests\Integrations;

use ErrorException;
use Illuminate\Support\Facades\Log;
use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\Exceptions\DeprecatedException;
use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhpunit;
use PHPUnit\Framework\Attributes\Test;

/**
 * @group deprecations
 *
 * @requires PHPUnit < 10
 */
#[Group('deprecations')]
#[RequiresPhpunit('< 10')]
#[WithConfig('ray.send_deprecated_notices_to_ray', false)]
class PhpUnit9DeprecationsTest extends TestCase
{
    /** {@inheritDoc} */
    public function ignorePackageDiscoveriesFrom()
    {
        return ['*', 'spatie/laravel-ray'];
    }

    /** @test */
    #[Test]
    public function handle_php81_deprecations_using_logs()
    {
        $this->expectException(DeprecatedException::class);

        Log::shouldReceive('channel')
            ->once()->with('deprecations')
            ->andReturnSelf()
            ->shouldReceive('warning')
            ->once()
            ->withArgs(function ($message) {
                return strpos($message, 'zzz in') !== false;
            });

        trigger_error('zzz', E_USER_DEPRECATED);
    }

    /** @test */
    #[Test]
    public function handle_php81_deprecations_using_phpunit_exception()
    {
        $this->expectException(DeprecatedException::class);
        $this->expectExceptionMessage('zzz');

        trigger_error('zzz', E_USER_DEPRECATED);
    }

    /**
     * @test
     *
     * @define-env defineConvertDeprecationsToExceptions
     */
    #[Test]
    public function handle_php81_deprecations_using_laravel_exception()
    {
        $this->expectException(DeprecatedException::class);
        $this->expectExceptionMessage('zzz');

        trigger_error('zzz', E_USER_DEPRECATED);
    }

    /**
     * @test
     *
     * @define-env defineSkippedConvertDeprecationsToExceptions
     */
    #[Test]
    public function handle_php81_deprecations_using_laravel_exception_using_()
    {
        $this->withoutDeprecationHandling();

        $this->expectException(ErrorException::class);
        $this->expectExceptionMessage('zzz');

        trigger_error('zzz', E_USER_DEPRECATED);
    }

    /**
     * Define environment.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function defineConvertDeprecationsToExceptions($app)
    {
        $value = $_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS'] ?? null;
        $_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS'] = true;

        $this->beforeApplicationDestroyed(function () use ($value) {
            if (\is_null($value)) {
                unset($_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS']);
            } else {
                $_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS'] = $value;
            }
        });
    }

    /**
     * Define environment.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function defineSkippedConvertDeprecationsToExceptions($app)
    {
        $value = $_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS'] ?? null;
        $_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS'] = false;

        $this->beforeApplicationDestroyed(function () use ($value) {
            if (\is_null($value)) {
                unset($_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS']);
            } else {
                $_ENV['TESTBENCH_CONVERT_DEPRECATIONS_TO_EXCEPTIONS'] = $value;
            }
        });
    }
}
