<?php

namespace Orchestra\Testbench\Attributes;

use Orchestra\Testbench\PHPUnit\TestCase;
use PHPUnit\Framework\Attributes\Test;

class WithMigrationTest extends TestCase
{
    /** @test */
    #[Test]
    public function it_can_be_resolved()
    {
        $this->assertSame(['laravel'], (new WithMigration)->types);
        $this->assertSame(['queue'], (new WithMigration('queue'))->types);
    }
}
