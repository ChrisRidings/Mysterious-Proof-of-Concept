<?php
namespace ExternalJobPackage\Queues;

use ExternalJobPackage\Interfaces\JobQueueInterface;
use ExternalJobPackage\Interfaces\JobRepositoryInterface;
use ExternalJobPackage\Interfaces\WorkerClientInterface;
use ExternalJobPackage\Interfaces\CallbackResolverInterface;
use ExternalJobPackage\Resolvers\StaticMethodCallbackResolver;
use ExternalJobPackage\Results\JobResult;

/**
 * JobQueue
 *
 */
class JobQueue implements JobQueueInterface
{
    private JobRepositoryInterface $repository;
    private CallbackResolverInterface $callbackResolver;

    public function __construct(
        JobRepositoryInterface $repository,
        ?CallbackResolverInterface $callbackResolver = null
    ) {
        $this->repository = $repository;
        $this->callbackResolver = $callbackResolver ?? new StaticMethodCallbackResolver();
    }

    /**
     * Add a job to the queue
     */
    public function add(string $token, string $target, array $payload, string $callbackId, ?string $failureCallbackId = null): void
    {
        $this->repository->createJob($token, $target, $payload, $callbackId, $failureCallbackId);
    }

    /**
     * Remove and return the next pending job from the queue
     */
    public function remove(): ?array
    {
        return $this->repository->getNextJob();
    }

    /**
     * Update the status of a job in the queue
     */
    public function updateStatus(string $token, string $status, ?array $result = null): void
    {
        $this->repository->updateJobStatus($token, $status, $result);
    }

    /**
     * Get callback ID for a job
     */
    public function getCallbackId(string $token): ?string
    {
        return $this->repository->getCallbackId($token);
    }

    /**
     * Get failure callback ID for a job
     */
    public function getFailureCallbackId(string $token): ?string
    {
        return $this->repository->getFailureCallbackId($token);
    }

    /**
     * Delete a job from the queue
     */
    public function delete(string $token): void
    {
        $this->repository->deleteJob($token);
    }

    /**
     * Process jobs from the queue
     *
     * Pulls jobs from queue and submits to workers up to max concurrent.
     * Updates status to 'running' when job is submitted to worker.
     *
     * @param WorkerClientInterface $workerClient The worker client to use
     * @param int $maxConcurrent Maximum number of concurrent jobs (default 1)
     * @return int Number of jobs started
     */
    public function process(WorkerClientInterface $workerClient, int $maxConcurrent = 1): int
    {
        $started = 0;

        // Get count of currently running jobs
        $runningCount = $this->repository->getRunningJobCount();
        $availableSlots = $maxConcurrent - $runningCount;

        for ($i = 0; $i < $availableSlots; $i++) {
            $job = $this->remove();

            if ($job === null) {
                break; // No jobs to process
            }

            $token = $job['token'];
            $payload = $job['payload'];

            try {
                // Submit job to worker (async - returns immediately)
                $httpCode = $workerClient->submit($token, $payload);

                if ($httpCode >= 200 && $httpCode < 300) {
                    // Update status to running
                    $this->updateStatus($token, 'running');
                    $started++;
                } else {
                    // Worker rejected the job
                    $errorMsg = "Worker returned HTTP $httpCode";
                    $this->updateStatus($token, 'failed', ['error' => $errorMsg]);

                    // Trigger failure callback if provided
                    $failureCallbackId = $this->getFailureCallbackId($token);
                    if ($failureCallbackId !== null) {
                        try {
                            $callback = $this->callbackResolver->resolve($failureCallbackId);
                            $result = new JobResult(false, '', $errorMsg);
                            $callback($result);
                        } catch (\Throwable $callbackEx) {
                            // Failure callback error - silently ignore
                        }
                    }
                }

            } catch (\Throwable $e) {
                // Failed to submit - update status and trigger failure callback
                $this->updateStatus($token, 'failed', ['error' => $e->getMessage()]);

                // Trigger failure callback if provided
                $failureCallbackId = $this->getFailureCallbackId($token);
                if ($failureCallbackId !== null) {
                    try {
                        $callback = $this->callbackResolver->resolve($failureCallbackId);
                        $result = new JobResult(false, '', $e->getMessage());
                        $callback($result);
                    } catch (\Throwable $callbackEx) {
                        // Failure callback error - silently ignore
                    }
                }
            }
        }

        return $started;
    }

    /**
     * Default callback resolver for static class methods
     *
     * Supports format: 'ClassName::methodName'
     */
    public function resolveCallback(string $callbackId): callable
    {
        return $this->callbackResolver->resolve($callbackId);
    }
}
