<?php
namespace ExternalJobPackage\Tests\Queues;

use PHPUnit\Framework\TestCase;
use ExternalJobPackage\Queues\JobQueue;
use ExternalJobPackage\Repositories\SqliteJobRepository;
use ExternalJobPackage\Interfaces\WorkerClientInterface;
use ExternalJobPackage\Resolvers\StaticMethodCallbackResolver;
use ExternalJobPackage\Results\JobResult;

/**
 * Tests for JobQueue
 *
 * Uses in-memory SQLite repository and mock worker client.
 */
class JobQueueTest extends TestCase
{
    private JobQueue $queue;
    private SqliteJobRepository $repository;
    private StaticMethodCallbackResolver $resolver;

    protected function setUp(): void
    {
        $this->repository = new SqliteJobRepository(':memory:');
        $this->resolver = new StaticMethodCallbackResolver();
        $this->queue = new JobQueue($this->repository, $this->resolver);
    }

    /**
     * Create a mock worker client that returns success
     */
    private function createSuccessWorker(): WorkerClientInterface
    {
        return new class implements WorkerClientInterface {
            public function submit(string $token, array $payload): int
            {
                return 200;
            }
        };
    }

    /**
     * Create a mock worker client that returns failure
     */
    private function createFailingWorker(): WorkerClientInterface
    {
        return new class implements WorkerClientInterface {
            public function submit(string $token, array $payload): int
            {
                return 500;
            }
        };
    }

    /**
     * Create a mock worker client that throws exception
     */
    private function createExceptionWorker(): WorkerClientInterface
    {
        return new class implements WorkerClientInterface {
            public function submit(string $token, array $payload): int
            {
                throw new \RuntimeException('Connection failed');
            }
        };
    }

    /**
     * Test adding and removing a job
     */
    public function testAddAndRemoveJob(): void
    {
        $this->queue->add('token1', 'target1', ['data'], 'Callback::handle');

        $job = $this->queue->remove();

        $this->assertNotNull($job);
        $this->assertEquals('token1', $job['token']);
        $this->assertEquals('target1', $job['target']);
    }

    /**
     * Test process submits job to worker
     */
    public function testProcessSubmitsJobToWorker(): void
    {
        $this->queue->add('token1', 'target', ['data'], 'Callback::handle');
        $worker = $this->createSuccessWorker();

        $started = $this->queue->process($worker, 1);

        $this->assertEquals(1, $started);

        // Job should be marked as running
        $runningCount = $this->repository->getRunningJobCount();
        $this->assertEquals(1, $runningCount);
    }

    /**
     * Test process respects max concurrent limit
     */
    public function testProcessRespectsMaxConcurrent(): void
    {
        // Add 3 jobs
        $this->queue->add('token1', 'target', [], 'Callback::handle');
        $this->queue->add('token2', 'target', [], 'Callback::handle');
        $this->queue->add('token3', 'target', [], 'Callback::handle');

        $worker = $this->createSuccessWorker();

        // Process with max=2
        $started = $this->queue->process($worker, 2);

        $this->assertEquals(2, $started);
    }

    /**
     * Test process marks job as failed when worker returns error
     */
    public function testProcessMarksJobFailedOnWorkerError(): void
    {
        $this->queue->add('token1', 'target', [], 'Callback::handle');
        $worker = $this->createFailingWorker();

        $this->queue->process($worker, 1);

        // Job should be marked as failed (not running)
        $runningCount = $this->repository->getRunningJobCount();
        $this->assertEquals(0, $runningCount);

        // Verify job status is failed by checking it doesn't appear as pending
        $job = $this->queue->remove();
        $this->assertNull($job);
    }

    /**
     * Test process triggers failure callback on exception
     */
    public function testProcessTriggersFailureCallbackOnException(): void
    {
        $this->queue->add('token1', 'target', [], 'Callback::handle');
        $worker = $this->createExceptionWorker();

        $this->queue->process($worker, 1);

        // Job should be marked as failed (not running)
        $runningCount = $this->repository->getRunningJobCount();
        $this->assertEquals(0, $runningCount);

        // Verify job status is failed by checking it doesn't appear as pending
        $job = $this->queue->remove();
        $this->assertNull($job);
    }

    /**
     * Test callback resolver with valid handler
     */
    public function testResolveCallbackWithValidHandler(): void
    {
        $callback = $this->resolver->resolve('ExternalJobPackage\Tests\Queues\JobQueueTest::dummyHandler');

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
     * Test callback resolver throws on invalid format
     */
    public function testResolveCallbackThrowsOnInvalidFormat(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Callback ID must be in format");

        $this->resolver->resolve('InvalidCallback');
    }

    /**
     * Test callback resolver throws on missing class
     */
    public function testResolveCallbackThrowsOnMissingClass(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Class not found");

        $this->resolver->resolve('NonExistentClass::method');
    }

    /**
     * Test delete removes job
     */
    public function testDeleteRemovesJob(): void
    {
        $this->queue->add('token1', 'target', [], 'Callback::handle');
        $this->queue->delete('token1');

        $callbackId = $this->queue->getCallbackId('token1');
        $this->assertNull($callbackId);
    }
}
