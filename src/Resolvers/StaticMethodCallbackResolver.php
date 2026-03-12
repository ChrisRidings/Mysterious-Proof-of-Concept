<?php
namespace ExternalJobPackage\Resolvers;

use ExternalJobPackage\Interfaces\CallbackResolverInterface;

/**
 * Resolves static method callbacks in format 'ClassName::methodName'
 */
class StaticMethodCallbackResolver implements CallbackResolverInterface
{
    /**
     * Resolve a callback ID to a callable
     *
     * @param string $callbackId The callback identifier (e.g., 'ClassName::methodName')
     * @return callable The resolved callable
     * @throws \RuntimeException If the callback cannot be resolved
     */
    public function resolve(string $callbackId): callable
    {
        if (strpos($callbackId, '::') === false) {
            throw new \RuntimeException("Callback ID must be in format 'ClassName::methodName', got: $callbackId");
        }

        list($class, $method) = explode('::', $callbackId, 2);

        if (!class_exists($class)) {
            throw new \RuntimeException("Class not found: $class");
        }

        if (!method_exists($class, $method)) {
            throw new \RuntimeException("Method not found: $callbackId");
        }

        return [$class, $method];
    }
}
