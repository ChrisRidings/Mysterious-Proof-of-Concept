<?php
namespace ExternalJobPackage\Interfaces;

/**
 * Interface for the main job service
 */
interface JobServiceInterface
{
    /**
     * Submit a job to a specific target
     *
     * @param string $target The target system/queue to send the job to
     * @param array $payload The complete data to pass to the job
     * @param string $callbackId Identifier for the callback (e.g., 'App\Jobs\MyJob::handle')
     * @param string|null $failureCallbackId Optional identifier for failure callback
     * @return string The job token for tracking
     */
    public function submitJob(string $target, array $payload, string $callbackId, ?string $failureCallbackId = null): string;

    /**
     * Complete a job with the result from the worker
     *
     * @param string $token The job token
     * @param string $output The output from the worker
     * @return void
     */
    public function completeJob(string $token, string $output): void;
}
