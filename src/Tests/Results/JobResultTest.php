<?php
namespace ExternalJobPackage\Tests\Results;

use PHPUnit\Framework\TestCase;
use ExternalJobPackage\Results\JobResult;

/**
 * Tests for JobResult value object
 */
class JobResultTest extends TestCase
{
    /**
     * Test successful result
     */
    public function testSuccessfulResult(): void
    {
        $result = new JobResult(true, 'output data', null);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('output data', $result->getOutput());
        $this->assertNull($result->getError());
    }

    /**
     * Test failed result
     */
    public function testFailedResult(): void
    {
        $result = new JobResult(false, '', 'Something went wrong');

        $this->assertFalse($result->isSuccess());
        $this->assertEquals('', $result->getOutput());
        $this->assertEquals('Something went wrong', $result->getError());
    }

    /**
     * Test result with JSON output
     */
    public function testResultWithJsonOutput(): void
    {
        $jsonOutput = json_encode(['token' => 'abc123', 'status' => 'completed']);
        $result = new JobResult(true, $jsonOutput, null);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals($jsonOutput, $result->getOutput());
        $this->assertNull($result->getError());

        // Verify we can decode it back
        $decoded = json_decode($result->getOutput(), true);
        $this->assertEquals('abc123', $decoded['token']);
    }

    /**
     * Test result with empty output
     */
    public function testResultWithEmptyOutput(): void
    {
        $result = new JobResult(true, '', null);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('', $result->getOutput());
        $this->assertNull($result->getError());
    }

    /**
     * Test result with multiline error
     */
    public function testResultWithMultilineError(): void
    {
        $error = "Error occurred\nStack trace:\nLine 1\nLine 2";
        $result = new JobResult(false, '', $error);

        $this->assertFalse($result->isSuccess());
        $this->assertEquals($error, $result->getError());
    }
}
