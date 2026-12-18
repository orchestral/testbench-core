<?php

namespace Orchestra\Testbench\Tests\Databases;

use Orchestra\Testbench\TestCase;

/**
 * @group without-parallel
 */
class ParallelTestingDatabaseWithoutParallelTestingTest extends TestCase
{
    /** {@inheritDoc} */
    #[\Override]
    protected function defineEnvironment($app)
    {
        $app['config']->set('database.connections.file', [
            'driver' => 'sqlite',
            'database' => '/path/to/database.sqlite',
            'prefix' => '',
        ]);

        $this->usesParallelTestingDatabase($app, 'file');
    }

    /** @test */
    public function it_keeps_the_database_when_not_running_in_parallel()
    {
        $this->assertSame('/path/to/database.sqlite', config('database.connections.file.database'));
    }
}
