<?php
namespace ExternalJobPackage\Tests\Repositories;

use PHPUnit\Framework\TestCase;
use ExternalJobPackage\Interfaces\JobRepositoryInterface;

/**
 * Abstract base test for JobRepositoryInterface implementations
 *
 * All repository implementations should extend this test case
 * and override setUp() to provide their specific repository.
 */
abstract class JobRepositoryTestCase extends TestCase
{
    protected JobRepositoryInterface $repository;

    /**
     * Override this method to provide the repository implementation
     */
    abstract protected function createRepository(): JobRepositoryInterface;

    protected function setUp(): void
    {
        $this->repository = $this->createRepository();
    }

    /**
     * Test creating a job and retrieving it
     */
    public function testCreateJobAndGetNextJob(): void
    {
        $token = 'test_token_1';
        $target = 'docker_worker';
        $payload = ['sleep_seconds' => 5, 'callback_url' => 'http://localhost/callback'];
        $callbackId = 'TestHandler::handle';

        $this->repository->createJob($token, $target, $payload, $callbackId);

        $job = $this->repository->getNextJob();

        $this->assertNotNull($job);
        $this->assertEquals($token, $job['token']);
        $this->assertEquals($target, $job['target']);
        $this->assertEquals($payload, $job['payload']);
        $this->assertEquals($callbackId, $job['callbackId']);
    }

    /**
     * Test creating a job with failure callback
     */
    public function testCreateJobWithFailureCallback(): void
    {
        $token = 'test_token_1';
        $callbackId = 'TestHandler::handle';
        $failureCallbackId = 'TestHandler::handleFailure';

        $this->repository->createJob($token, 'target', [], $callbackId, $failureCallbackId);

        $retrievedCallbackId = $this->repository->getCallbackId($token);
        $retrievedFailureCallbackId = $this->repository->getFailureCallbackId($token);

        $this->assertEquals($callbackId, $retrievedCallbackId);
        $this->assertEquals($failureCallbackId, $retrievedFailureCallbackId);
    }

    /**
     * Test getNextJob returns null when no jobs
     */
    public function testGetNextJobReturnsNullWhenEmpty(): void
    {
        $job = $this->repository->getNextJob();

        $this->assertNull($job);
    }

    /**
     * Test jobs are returned in FIFO order
     */
    public function testJobsReturnedInFifoOrder(): void
    {
        $this->repository->createJob('token_1', 'target', [], 'callback1');
        $this->repository->createJob('token_2', 'target', [], 'callback2');

        // Get first job and mark as running (so it's not returned again)
        $job1 = $this->repository->getNextJob();
        $this->repository->updateJobStatus('token_1', 'running');

        // Get second job
        $job2 = $this->repository->getNextJob();

        $this->assertEquals('token_1', $job1['token']);
        $this->assertEquals('token_2', $job2['token']);
    }

    /**
     * Test updating job status
     */
    public function testUpdateJobStatus(): void
    {
        $token = 'test_token';
        $this->repository->createJob($token, 'target', [], 'callback');

        $this->repository->updateJobStatus($token, 'running', ['output' => 'test output']);

        // After updating to running, getNextJob should not return it (only pending)
        $job = $this->repository->getNextJob();
        $this->assertNull($job);
    }

    /**
     * Test getRunningJobCount
     */
    public function testGetRunningJobCount(): void
    {
        // Initially 0
        $this->assertEquals(0, $this->repository->getRunningJobCount());

        // Create and mark jobs as running
        $this->repository->createJob('token_1', 'target', [], 'callback');
        $this->repository->createJob('token_2', 'target', [], 'callback');

        $this->repository->updateJobStatus('token_1', 'running');
        $this->repository->updateJobStatus('token_2', 'running');

        $this->assertEquals(2, $this->repository->getRunningJobCount());
    }

    /**
     * Test deleteJob
     */
    public function testDeleteJob(): void
    {
        $token = 'test_token';
        $this->repository->createJob($token, 'target', [], 'callback');

        $this->repository->deleteJob($token);

        $callbackId = $this->repository->getCallbackId($token);
        $this->assertNull($callbackId);
    }

    /**
     * Test deleteAllJobs
     */
    public function testDeleteAllJobs(): void
    {
        // Create jobs with different statuses
        $this->repository->createJob('pending_job', 'target', [], 'callback');
        $this->repository->createJob('running_job', 'target', [], 'callback');
        $this->repository->createJob('completed_job', 'target', [], 'callback');

        $this->repository->updateJobStatus('completed_job', 'completed');

        $deletedCount = $this->repository->deleteAllJobs();

        $this->assertEquals(3, $deletedCount);

        // Verify all jobs are gone
        $this->assertNull($this->repository->getCallbackId('pending_job'));
        $this->assertNull($this->repository->getCallbackId('running_job'));
        $this->assertNull($this->repository->getCallbackId('completed_job'));
    }

    /**
     * Test getAllJobs
     */
    public function testGetAllJobs(): void
    {
        // Create jobs
        $this->repository->createJob('token_1', 'target', [], 'callback1');
        $this->repository->createJob('token_2', 'target', [], 'callback2');
        $this->repository->updateJobStatus('token_1', 'running');

        $jobs = $this->repository->getAllJobs();

        $this->assertCount(2, $jobs);

        // Find jobs by token
        $jobMap = [];
        foreach ($jobs as $job) {
            $jobMap[$job['token']] = $job['status'];
        }

        $this->assertEquals('running', $jobMap['token_1']);
        $this->assertEquals('pending', $jobMap['token_2']);
    }

    /**
     * Test getCallbackId returns null for non-existent job
     */
    public function testGetCallbackIdReturnsNullForNonExistentJob(): void
    {
        $callbackId = $this->repository->getCallbackId('non_existent_token');

        $this->assertNull($callbackId);
    }

    /**
     * Test getFailureCallbackId returns null when not set
     */
    public function testGetFailureCallbackIdReturnsNullWhenNotSet(): void
    {
        $this->repository->createJob('token', 'target', [], 'callback');

        $failureCallbackId = $this->repository->getFailureCallbackId('token');

        $this->assertNull($failureCallbackId);
    }
}
