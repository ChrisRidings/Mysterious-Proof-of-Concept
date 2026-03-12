<?php
namespace ExternalJobPackage\Workers;

use ExternalJobPackage\Interfaces\WorkerClientInterface;

/**
 * DockerWorkerClient - Submits jobs to Docker containers running FastAPI workers
 *
 * This client submits jobs to Docker containers via HTTP POST requests.
 * The workers process jobs asynchronously and call back when complete.
 */
class DockerWorkerClient implements WorkerClientInterface
{
    private string $workerUrl;

    /**
     * @param string $workerUrl The URL of the Docker worker (e.g., 'http://localhost:8000')
     */
    public function __construct(string $workerUrl)
    {
        $this->workerUrl = rtrim($workerUrl, '/');
    }

    /**
     * Submit a job to the Docker worker
     *
     * The worker will process the job asynchronously and call back when complete.
     * The payload is passed through to the worker as-is.
     *
     * @return int HTTP status code (200-299 = success)
     */
    public function submit(string $token, array $payload): int
    {
        // Pass the entire payload to the worker
        // The worker decides what to do with it
        $data = [
            'token' => $token,
            'payload' => $payload,
        ];

        $ch = curl_init($this->workerUrl . '/run-job');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Short timeout - we don't wait for response

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode;
    }
}
