<?php
namespace ExternalJobPackage\Interfaces;

/**
 * Interface for job queue operations
 */
interface JobQueueInterface
{
    /**
     * Add a job to the queue
     *
     * @param string $token Unique job identifier
     * @param string $target The target worker/queue name
     * @param array $payload The job data
     * @param string $callbackId Identifier for the callback (e.g., 'App\Jobs\MyJob::handle')
     * @param string|null $failureCallbackId Optional identifier for failure callback
     */
    public function add(string $token, string $target, array $payload, string $callbackId, ?string $failureCallbackId = null): void;

    /**
     * Remove and return the next pending job
     *
     * @return array{token: string, target: string, payload: array, callbackId: string}|null
     */
    public function remove(): ?array;

    /**
     * Update job status
     */
    public function updateStatus(string $token, string $status, ?array $result = null): void;

    /**
     * Get callback ID for a job
     */
    public function getCallbackId(string $token): ?string;

    /**
     * Get failure callback ID for a job
     */
    public function getFailureCallbackId(string $token): ?string;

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
    public function process(WorkerClientInterface $workerClient, int $maxConcurrent = 1): int;

    /**
     * Resolve a callback ID to a callable
     *
     * Supports format: 'ClassName::methodName'
     *
     * @param string $callbackId The callback identifier
     * @return callable The resolved callback
     * @throws \RuntimeException If the callback cannot be resolved
     */
    public function resolveCallback(string $callbackId): callable;

    /**
     * Delete a job from the queue
     */
    public function delete(string $token): void;
}
