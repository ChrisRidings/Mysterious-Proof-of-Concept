<?php
namespace ExternalJobPackage\Interfaces;

/**
 * Interface for worker clients
 */
interface WorkerClientInterface
{
    /**
     * Submit a job to be executed asynchronously
     *
     * @return int HTTP status code from the worker
     */
    public function submit(string $token, array $payload): int;
}
