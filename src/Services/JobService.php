<?php
namespace ExternalJobPackage\Services;

use ExternalJobPackage\Interfaces\JobServiceInterface;
use ExternalJobPackage\Interfaces\JobQueueInterface;
use ExternalJobPackage\Interfaces\WorkerClientInterface;
use ExternalJobPackage\Interfaces\CallbackResolverInterface;
use ExternalJobPackage\Resolvers\StaticMethodCallbackResolver;
use ExternalJobPackage\Results\JobResult;

/**
 * JobService - Main service for submitting and managing remote jobs
 *
 */
class JobService implements JobServiceInterface
{
    private JobQueueInterface $jobQueue;
    private WorkerClientInterface $workerClient;
    private CallbackResolverInterface $callbackResolver;

    public function __construct(
        JobQueueInterface $jobQueue,
        WorkerClientInterface $workerClient,
        ?CallbackResolverInterface $callbackResolver = null
    ) {
        $this->jobQueue = $jobQueue;
        $this->workerClient = $workerClient;
        $this->callbackResolver = $callbackResolver ?? new StaticMethodCallbackResolver();
    }

    /**
     * Submit a job to a target remote system
     *
     * @param string $target The target system/queue to send the job to
     * @param array $payload The complete data to pass to the job
     * @param string $callbackId Identifier for the callback (e.g., 'App\Jobs\MyJob::handle')
     * @param string|null $failureCallbackId Optional identifier for failure callback
     * @return string The job token for tracking
     */
    public function submitJob(string $target, array $payload, string $callbackId, ?string $failureCallbackId = null): string
    {
        $token = $this->generateToken($target);

        $enrichedPayload = [
            '_meta' => [
                'token' => $token,
                'target' => $target,
                'submitted_at' => time(),
            ],
            'data' => $payload,
        ];

        // Add job to queue with 'pending' status
        $this->jobQueue->add($token, $target, $enrichedPayload, $callbackId, $failureCallbackId);

        return $token;
    }

    /**
     * Complete a job with the result from the worker
     *
     *
     * @param string $token The job token
     * @param string $output The output from the worker (JSON string)
     * @return void
     */
    public function completeJob(string $token, string $output): void
    {
        // Parse the output to check for errors
        $outputData = json_decode($output, true);
        $hasError = isset($outputData['error']) && $outputData['error'] !== null;

        if ($hasError) {
            // Job failed - use failure callback if available
            $failureCallbackId = $this->jobQueue->getFailureCallbackId($token);

            if ($failureCallbackId !== null) {
                $callback = $this->callbackResolver->resolve($failureCallbackId);
                $result = new JobResult(false, $output, $outputData['error']);
                $callback($result);
            }
        } else {
            // Job succeeded - use success callback
            $callbackId = $this->jobQueue->getCallbackId($token);

            if ($callbackId === null) {
                throw new \RuntimeException("No callback found for token: $token");
            }

            $callback = $this->callbackResolver->resolve($callbackId);
            $result = new JobResult(true, $output, null);
            $callback($result);
        }

        $this->jobQueue->delete($token);
    }

    private function generateToken(string $target): string
    {
        return sprintf(
            '%s_%s_%s',
            $target,
            time(),
            bin2hex(random_bytes(8))
        );
    }
}
