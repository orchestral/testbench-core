<?php

namespace Orchestra\Testbench\Foundation\Actions;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\PackageManifest;

/**
 * @internal
 */
final class RefreshPackageDiscovery
{
    /**
     * Execute the command.
     *
     * @param  \Illuminate\Contracts\Foundation\Application  $app
     * @return void
     */
    public function handle(Application $app): void
    {
        $app->make(PackageManifest::class)->build();
    }
}
