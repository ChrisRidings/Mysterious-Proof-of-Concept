<?php
namespace ExternalJobPackage\Results;

use ExternalJobPackage\Interfaces\JobResultInterface;

/**
 * Simple job result that returns text output
 */
class JobResult implements JobResultInterface
{
    private string $output;
    private bool $success;
    private ?string $error;

    public function __construct(bool $success, string $output, ?string $error = null)
    {
        $this->success = $success;
        $this->output = $output;
        $this->error = $error;
    }

    public function getOutput(): string
    {
        return $this->output;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getError(): ?string
    {
        return $this->error;
    }
}
