<?php
namespace ExternalJobPackage\Interfaces;

/**
 * Interface for job repository storage
 *
 */
interface JobRepositoryInterface
{
    /**
     * Create a new job with callback ID
     *
     * @param string $token Unique job identifier
     * @param string $target The target worker/queue name
     * @param array $payload The job data
     * @param string $callbackId Identifier for the callback (e.g., 'App\Jobs\MyJob::handle')
     * @param string|null $failureCallbackId Optional identifier for failure callback
     */
    public function createJob(string $token, string $target, array $payload, string $callbackId, ?string $failureCallbackId = null): void;

    /**
     * Get next pending job and mark as processing
     *
     * @return array{token: string, target: string, payload: array, callbackId: string}|null
     */
    public function getNextJob(): ?array;

    /**
     * Update job status and store result
     */
    public function updateJobStatus(string $token, string $status, ?array $result = null): void;

    /**
     * Get callback ID for a job
     */
    public function getCallbackId(string $token): ?string;

    /**
     * Get failure callback ID for a job
     */
    public function getFailureCallbackId(string $token): ?string;

    /**
     * Get count of jobs with 'running' status
     */
    public function getRunningJobCount(): int;

    /**
     * Delete a job from the repository
     */
    public function deleteJob(string $token): void;

    /**
     * Delete all jobs from the repository
     */
    public function deleteAllJobs(): int;

    /**
     * Get all jobs from the repository
     *
     * @return array<array{token: string, status: string}>
     */
    public function getAllJobs(): array;
}
