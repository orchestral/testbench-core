<?php

namespace Orchestra\Testbench\Tests\Functions;

use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function Orchestra\Testbench\tokenize_for_parallel_testing;

class TokenizeForParallelTestingTest extends TestCase
{
    /** @var array<string, mixed> */
    protected array $originalServerVariables = [];

    /** {@inheritDoc} */
    #[\Override]
    protected function setUp(): void
    {
        $this->originalServerVariables = array_intersect_key($_SERVER, array_flip(['LARAVEL_PARALLEL_TESTING', 'TEST_TOKEN']));

        parent::setUp();
    }

    /** {@inheritDoc} */
    #[\Override]
    protected function tearDown(): void
    {
        parent::tearDown();

        unset($_SERVER['LARAVEL_PARALLEL_TESTING'], $_SERVER['TEST_TOKEN']);

        $_SERVER = array_merge($_SERVER, $this->originalServerVariables);
    }

    /** @test */
    #[Test]
    public function it_returns_the_original_value_when_not_in_parallel_testing()
    {
        unset($_SERVER['LARAVEL_PARALLEL_TESTING'], $_SERVER['TEST_TOKEN']);

        $this->assertSame('testing', tokenize_for_parallel_testing('testing'));
        $this->assertSame('testing', tokenize_for_parallel_testing('testing', prepend: true));
    }

    /** @test */
    #[Test]
    public function it_tokenizes_the_value_when_in_parallel_testing()
    {
        $_SERVER['LARAVEL_PARALLEL_TESTING'] = 1;
        $_SERVER['TEST_TOKEN'] = '5';

        $this->assertSame('testing_test_5', tokenize_for_parallel_testing('testing'));
        $this->assertSame('test_5_testing', tokenize_for_parallel_testing('testing', prepend: true));
    }
}
