<?php

namespace Orchestra\Testbench\Bootstrap;

use Dotenv\Dotenv;
use Illuminate\Support\Collection;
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
        $environmentPath = $app->environmentPath();

        /** @phpstan-ignore method.notFound */
        $environmentFile = self::resolveEnvironmentFile($environmentPath, $app->environmentFile());

        if (\is_null($environmentFile)) {
            return Dotenv::create(
                Env::getRepository(), (string) realpath(join_paths(__DIR__, 'stubs')), '.env.testbench'
            );
        }

        return Dotenv::create(Env::getRepository(), $environmentPath, $environmentFile);
    }

    /**
     * Resolve the environment file to load, preferring the parallel testing tokenized file.
     *
     * @internal
     *
     * @param  string  $environmentPath
     * @param  string  $environmentFile
     * @return string|null
     */
    public static function resolveEnvironmentFile(string $environmentPath, string $environmentFile = '.env'): ?string
    {
        /** @var string|null $resolved */
        $resolved = (new Collection([tokenize_for_parallel_testing($environmentFile), $environmentFile]))
            ->unique()
            ->first(static fn (string $file) => is_file(join_paths($environmentPath, $file)));

        return $resolved;
    }
}
