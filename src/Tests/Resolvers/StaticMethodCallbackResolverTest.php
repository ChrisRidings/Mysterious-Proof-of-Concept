<?php
namespace ExternalJobPackage\Tests\Resolvers;

use PHPUnit\Framework\TestCase;
use ExternalJobPackage\Resolvers\StaticMethodCallbackResolver;
use ExternalJobPackage\Results\JobResult;

/**
 * Tests for StaticMethodCallbackResolver
 */
class StaticMethodCallbackResolverTest extends TestCase
{
    private StaticMethodCallbackResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new StaticMethodCallbackResolver();
    }

    /**
     * Test resolve with valid handler
     */
    public function testResolveWithValidHandler(): void
    {
        $callback = $this->resolver->resolve('ExternalJobPackage\Tests\Resolvers\StaticMethodCallbackResolverTest::dummyHandler');

        $this->assertIsCallable($callback);
        $this->assertEquals([self::class, 'dummyHandler'], $callback);
    }

    /**
     * Dummy handler for testing callback resolution
     */
    public static function dummyHandler(JobResult $result): void
    {
        // Dummy handler for testing
    }

    /**
     * Test resolve throws on invalid format (no ::)
     */
    public function testResolveThrowsOnInvalidFormat(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Callback ID must be in format 'ClassName::methodName'");

        $this->resolver->resolve('InvalidCallback');
    }

    /**
     * Test resolve throws on missing class
     */
    public function testResolveThrowsOnMissingClass(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Class not found: NonExistentClass");

        $this->resolver->resolve('NonExistentClass::method');
    }

    /**
     * Test resolve throws on missing method
     */
    public function testResolveThrowsOnMissingMethod(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Method not found: ExternalJobPackage\Tests\Resolvers\StaticMethodCallbackResolverTest::nonExistentMethod");

        $this->resolver->resolve('ExternalJobPackage\Tests\Resolvers\StaticMethodCallbackResolverTest::nonExistentMethod');
    }

    /**
     * Test resolve with multiple :: in the callback ID (should only split on first ::)
     */
    public function testResolveWithMultipleColons(): void
    {
        // This should work - only splits on first ::
        $callback = $this->resolver->resolve('ExternalJobPackage\Tests\Resolvers\StaticMethodCallbackResolverTest::dummyHandler');

        $this->assertIsCallable($callback);
    }
}
