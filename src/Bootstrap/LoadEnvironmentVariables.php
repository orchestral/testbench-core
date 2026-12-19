<?php

namespace Orchestra\Testbench\Bootstrap;

use Dotenv\Dotenv;
use Orchestra\Sidekick\Env;

use function Orchestra\Sidekick\Filesystem\join_paths;
use function Orchestra\Testbench\tokenize_for_parallel_testing;

/**
 * @internal
 */
final class LoadEnvironmentVariables extends \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables
{
    /** {@inheritDoc} */
    #[\Override]
    protected function createDotenv($app)
    {
        /** @phpstan-ignore method.notFound */
        $environmentFile = tokenize_for_parallel_testing($app->environmentFile());

        /** @phpstan-ignore method.notFound */
        if (! is_file(join_paths($app->environmentPath(), $environmentFile))) {
            return Dotenv::create(
                Env::getRepository(), (string) realpath(join_paths(__DIR__, 'stubs')), '.env.testbench'
            );
        }

        return parent::createDotenv($app);
    }
}
