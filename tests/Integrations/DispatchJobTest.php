<?php

namespace Orchestra\Testbench\Tests;

use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\Test;
use Workbench\App\Jobs\RegisterUser;

class DispatchJobTest extends TestCase
{
    /** @test */
    #[Test]
    public function it_can_triggers_expected_jobs()
    {
        Bus::fake();

        dispatch(new RegisterUser);

        Bus::assertDispatched(RegisterUser::class);
    }
}
