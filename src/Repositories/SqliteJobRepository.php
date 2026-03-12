<?php
namespace ExternalJobPackage\Repositories;

use ExternalJobPackage\Interfaces\JobRepositoryInterface;
use PDO;

/**
 * SqliteJobRepository - SQLite implementation of JobRepositoryInterface
 *
 */
class SqliteJobRepository implements JobRepositoryInterface
{
    private PDO $db;
    private string $tableName;

    public function __construct(?string $dbPath = null, string $tableName = 'jobs')
    {
        $dbPath = $dbPath ?? getcwd() . '/jobs.db';
        $this->tableName = $tableName;

        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->db = new PDO("sqlite:$dbPath");
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->createTable();
    }

    private function createTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->tableName} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            token TEXT NOT NULL UNIQUE,
            target TEXT NOT NULL,
            payload TEXT NOT NULL,
            callback_id TEXT NOT NULL,
            failure_callback_id TEXT,
            result TEXT,
            status TEXT DEFAULT 'pending',
            created_at INTEGER NOT NULL,
            processed_at INTEGER,
            completed_at INTEGER
        )";

        $this->db->exec($sql);
        $this->db->exec("CREATE INDEX IF NOT EXISTS idx_token ON {$this->tableName}(token)");
        $this->db->exec("CREATE INDEX IF NOT EXISTS idx_status ON {$this->tableName}(status)");
    }

    public function createJob(string $token, string $target, array $payload, string $callbackId, ?string $failureCallbackId = null): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO {$this->tableName}
             (token, target, payload, callback_id, failure_callback_id, status, created_at)
             VALUES (:token, :target, :payload, :callback_id, :failure_callback_id, 'pending', :created_at)"
        );

        $stmt->execute([
            ':token' => $token,
            ':target' => $target,
            ':payload' => json_encode($payload),
            ':callback_id' => $callbackId,
            ':failure_callback_id' => $failureCallbackId,
            ':created_at' => time(),
        ]);
    }

    public function getNextJob(): ?array
    {
        // Just fetch the job, don't change status yet
        // Status will be updated after successful worker submission
        $stmt = $this->db->prepare(
            "SELECT id, token, target, payload, callback_id FROM {$this->tableName}
             WHERE status = 'pending'
             ORDER BY created_at ASC
             LIMIT 1"
        );
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return [
            'token' => $row['token'],
            'target' => $row['target'],
            'payload' => json_decode($row['payload'], true),
            'callbackId' => $row['callback_id'],
        ];
    }

    public function updateJobStatus(string $token, string $status, ?array $result = null): void
    {
        $resultJson = $result !== null ? json_encode($result) : null;

        $stmt = $this->db->prepare(
            "UPDATE {$this->tableName}
             SET status = :status, result = :result, completed_at = :completed_at
             WHERE token = :token"
        );

        $stmt->execute([
            ':token' => $token,
            ':status' => $status,
            ':result' => $resultJson,
            ':completed_at' => in_array($status, ['completed', 'failed']) ? time() : null,
        ]);
    }

    public function getCallbackId(string $token): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT callback_id FROM {$this->tableName} WHERE token = :token"
        );
        $stmt->execute([':token' => $token]);

        $callbackId = $stmt->fetchColumn();

        return $callbackId ?: null;
    }

    public function getFailureCallbackId(string $token): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT failure_callback_id FROM {$this->tableName} WHERE token = :token"
        );
        $stmt->execute([':token' => $token]);

        $callbackId = $stmt->fetchColumn();

        return $callbackId ?: null;
    }

    public function getRunningJobCount(): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM {$this->tableName} WHERE status = 'running'"
        );
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function deleteJob(string $token): void
    {
        $stmt = $this->db->prepare(
            "DELETE FROM {$this->tableName} WHERE token = :token"
        );
        $stmt->execute([':token' => $token]);
    }

    public function deleteAllJobs(): int
    {
        $stmt = $this->db->query("DELETE FROM {$this->tableName}");
        return $stmt->rowCount();
    }

    public function getAllJobs(): array
    {
        $stmt = $this->db->query("SELECT token, status FROM {$this->tableName}");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
