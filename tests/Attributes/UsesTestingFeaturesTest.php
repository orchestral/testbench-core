<?php

namespace Orchestra\Testbench\Tests\Attributes;

use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\Tests\TestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;

abstract class UsesTestingFeaturesTestBaseTestCase extends TestCase
{
    /**
     * @beforeClass
     */
    #[BeforeClass]
    public static function defineTestingFeatures()
    {
        static::usesTestingFeature(new WithConfig('fake.parent_attribute', true));
        static::usesTestingFeature(new WithConfig('fake.override_attribute', 'parent'));
        static::usesTestingFeature(new WithConfig('fake.override_attribute_2', 'parent'));
    }
}

#[WithConfig('fake.override_attribute', 'child')]
class UsesTestingFeaturesTest extends UsesTestingFeaturesTestBaseTestCase
{
    /**
     * @beforeClass
     */
    #[BeforeClass]
    public static function defineChildTestingFeatures()
    {
        static::usesTestingFeature(new WithConfig('fake.override_attribute_2', 'child'));
    }

    /** @test */
    #[Test]
    public function it_can_see_parent_attributes()
    {
        $this->assertSame(true, config('fake.parent_attribute'));
    }

    /** @test */
    #[Test]
    public function it_can_override_parent_attributes()
    {
        $this->assertSame('child', config('fake.override_attribute'));
        $this->assertSame('child', config('fake.override_attribute_2'));
    }
}
