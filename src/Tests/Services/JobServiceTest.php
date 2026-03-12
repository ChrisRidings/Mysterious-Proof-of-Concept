<?php
namespace ExternalJobPackage\Tests\Services;

use PHPUnit\Framework\TestCase;
use ExternalJobPackage\Services\JobService;
use ExternalJobPackage\Queues\JobQueue;
use ExternalJobPackage\Repositories\SqliteJobRepository;
use ExternalJobPackage\Interfaces\WorkerClientInterface;
use ExternalJobPackage\Results\JobResult;

/**
 * Tests for JobService
 *
 * Tests the orchestration layer that coordinates queue and workers.
 */
class JobServiceTest extends TestCase
{
    private JobService $jobService;
    private JobQueue $queue;
    private SqliteJobRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new SqliteJobRepository(':memory:');
        $this->queue = new JobQueue($this->repository);
        // Worker client not needed for these tests
        $this->jobService = new JobService($this->queue, $this->createMockWorker());
    }

    /**
     * Create a mock worker for testing
     */
    private function createMockWorker(): WorkerClientInterface
    {
        return new class implements WorkerClientInterface {
            public function submit(string $token, array $payload): int
            {
                return 200;
            }
        };
    }

    /**
     * Test submitJob creates job in queue
     */
    public function testSubmitJobCreatesJobInQueue(): void
    {
        $token = $this->jobService->submitJob(
            'docker_worker',
            ['sleep_seconds' => 5],
            'TestHandler::handle'
        );

        // Verify job was created
        $this->assertNotEmpty($token);
        $this->assertStringStartsWith('docker_worker_', $token);

        // Verify job is in queue
        $job = $this->queue->remove();
        $this->assertNotNull($job);
        $this->assertEquals($token, $job['token']);
        $this->assertEquals('docker_worker', $job['target']);
    }

    /**
     * Test submitJob with failure callback
     */
    public function testSubmitJobWithFailureCallback(): void
    {
        $token = $this->jobService->submitJob(
            'docker_worker',
            ['data' => 'test'],
            'TestHandler::handle',
            'TestHandler::handleFailure'
        );

        // Verify failure callback was stored
        $failureCallbackId = $this->queue->getFailureCallbackId($token);
        $this->assertEquals('TestHandler::handleFailure', $failureCallbackId);
    }

    /**
     * Test completeJob triggers callback and deletes job
     */
    public function testCompleteJobTriggersCallbackAndDeletesJob(): void
    {
        $callbackInvoked = false;
        $capturedOutput = null;

        // Create a test handler
        TestCallbackHandler::setSuccessHandler(function (JobResult $result) use (&$callbackInvoked, &$capturedOutput) {
            $callbackInvoked = true;
            $capturedOutput = $result->getOutput();
        });

        // Submit job
        $token = $this->jobService->submitJob(
            'docker_worker',
            ['data' => 'test'],
            'ExternalJobPackage\Tests\Services\TestCallbackHandler::success'
        );

        // Complete job
        $output = json_encode(['result' => 'success', 'data' => 'output']);
        $this->jobService->completeJob($token, $output);

        // Verify callback was invoked
        $this->assertTrue($callbackInvoked);
        $this->assertEquals($output, $capturedOutput);

        // Verify job was deleted
        $callbackId = $this->queue->getCallbackId($token);
        $this->assertNull($callbackId);
    }

    /**
     * Test completeJob throws for non-existent job
     */
    public function testCompleteJobThrowsForNonExistentJob(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No callback found for token: non_existent');

        $this->jobService->completeJob('non_existent', 'output');
    }

    /**
     * Test submitJob enriches payload with metadata
     */
    public function testSubmitJobEnrichesPayloadWithMetadata(): void
    {
        $token = $this->jobService->submitJob(
            'docker_worker',
            ['sleep_seconds' => 5, 'callback_url' => 'http://localhost/callback'],
            'TestHandler::handle'
        );

        $job = $this->queue->remove();

        // Verify payload was enriched
        $this->assertArrayHasKey('_meta', $job['payload']);
        $this->assertEquals($token, $job['payload']['_meta']['token']);
        $this->assertEquals('docker_worker', $job['payload']['_meta']['target']);
        $this->assertArrayHasKey('submitted_at', $job['payload']['_meta']);

        // Original data preserved
        $this->assertArrayHasKey('data', $job['payload']);
        $this->assertEquals(5, $job['payload']['data']['sleep_seconds']);
    }

    /**
     * Test token format
     */
    public function testTokenFormat(): void
    {
        $token = $this->jobService->submitJob('my_target', [], 'Callback::handle');

        // Token format: {target}_{timestamp}_{random}
        $parts = explode('_', $token);
        $this->assertCount(4, $parts); // target, timestamp, random(2 parts from bin2hex)
        $this->assertEquals('my', $parts[0]);
        $this->assertEquals('target', $parts[1]);
        $this->assertIsNumeric($parts[2]); // timestamp
    }
}

/**
 * Test callback handler for JobService tests
 */
class TestCallbackHandler
{
    private static $successHandler = null;

    public static function setSuccessHandler(callable $handler): void
    {
        self::$successHandler = $handler;
    }

    public static function success(JobResult $result): void
    {
        if (self::$successHandler !== null) {
            (self::$successHandler)($result);
        }
    }
}
