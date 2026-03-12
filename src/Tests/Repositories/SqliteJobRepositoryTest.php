<?php
namespace ExternalJobPackage\Tests\Repositories;

use ExternalJobPackage\Repositories\SqliteJobRepository;
use ExternalJobPackage\Interfaces\JobRepositoryInterface;

/**
 * Tests for SqliteJobRepository
 *
 * Uses in-memory SQLite for fast, isolated tests.
 */
class SqliteJobRepositoryTest extends JobRepositoryTestCase
{
    /**
     * Create SQLite repository for testing
     */
    protected function createRepository(): JobRepositoryInterface
    {
        return new SqliteJobRepository(':memory:');
    }
}
