<?php
namespace ExternalJobPackage\Interfaces;

/**
 * Interface for resolving callback IDs to callable functions
 *
 * Supports callback ID format: 'ClassName::methodName'
 */
interface CallbackResolverInterface
{
    /**
     * Resolve a callback ID to a callable
     *
     * @param string $callbackId The callback identifier (e.g., 'ClassName::methodName')
     * @return callable The resolved callable
     * @throws \RuntimeException If the callback cannot be resolved
     */
    public function resolve(string $callbackId): callable;
}
