<?php

namespace Orchestra\Testbench\Tests\Integrations;

use Orchestra\Testbench\Attributes\UsesVendor;
use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

use function Orchestra\Testbench\package_path;
use function Orchestra\Testbench\remote;

#[UsesVendor]
class ArtisanTest extends TestCase
{
    /**
     * @test
     *
     * @group core
     */
    #[Test]
    #[Group('core')]
    public function it_can_generate_the_same_output()
    {
        $phpBinary = \defined('PHP_BINARY') ? PHP_BINARY : (new PhpExecutableFinder)->find();

        $remote = remote('--version --no-ansi')->mustRun();

        $artisan = (new Process(
            command: [$phpBinary, 'artisan', '--version', '--no-ansi'],
            cwd: package_path('laravel'),
            env: ['TESTBENCH_WORKING_PATH' => package_path()],
        ))->mustRun();

        $this->assertSame(json_decode($artisan->getOutput(), true), json_decode($remote->getOutput(), true));
    }
}
