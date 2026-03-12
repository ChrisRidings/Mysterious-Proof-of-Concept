<?php
namespace ExternalJobPackage\Interfaces;

/**
 * Interface for job results
 *
 * The result is always returned as text (e.g., JSON, XML, plain text).
 * It's up to the user to parse and handle it in their callback.
 */
interface JobResultInterface
{
    /**
     * Get the result output as text
     */
    public function getOutput(): string;

    /**
     * Check if the job was successful
     */
    public function isSuccess(): bool;

    /**
     * Get error message if job failed
     */
    public function getError(): ?string;
}
