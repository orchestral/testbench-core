<?php

namespace Orchestra\Testbench\Tests\Concerns;

use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class InteractsWithPHPUnitTest extends TestCase
{
    /** @test */
    #[Test]
    public function it_can_resolve_the_correct_class_and_method_name()
    {
        $this->assertSame(__CLASS__, $this->resolvePhpUnitTestClassName());
        $this->assertSame('it_can_resolve_the_correct_class_and_method_name', $this->resolvePhpUnitTestMethodName());
    }
}
