<?php

namespace Tihloh\Prefab\Logs\Repositories;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use Tihloh\Prefab\DatabaseInterface;
use Tihloh\Prefab\PdoDatabaseAdapter;
use Tihloh\Prefab\Logs\Contracts\LogRepositoryInterface;
use Tihloh\Prefab\Logs\DTOs\LogEntry;
use Tihloh\Prefab\Logs\Support\CompactId;

/**
 * Database-backed audit-log repository.
 *
 * The historical PDO class name is retained for backward compatibility, but
 * storage now flows through DatabaseInterface. Plain PDO is automatically
 * adapted, while Prefab Database/framework adapters can be used directly.
 */
final class PdoLogRepository implements LogRepositoryInterface
{
    private DatabaseInterface $database;

    public function __construct(
        DatabaseInterface|PDO $database,
        private string $table = 'prefab_logs',
        private bool $legacyAutoIncrement = false,
    ) {
        $this->database = $database instanceof PDO
            ? new PdoDatabaseAdapter($database)
            : $database;

        $this->assertIdentifier($this->table);
        if (!$this->legacyAutoIncrement) {
            $this->ensureSchema();
        } else {
            // Legacy integrations provision and maintain their own numeric ID schema.
            $this->database->select("SELECT id FROM {$this->table} WHERE 1=0");
        }
    }

    public function record(LogEntry $entry): int|string
    {
        $id = $this->legacyAutoIncrement ? null : CompactId::make();
        $idColumn = $this->legacyAutoIncrement ? '' : 'id, ';
        $idValue = $this->legacyAutoIncrement ? '' : ':id, ';

        $sql = "INSERT INTO {$this->table}
            ({$idColumn}action, subject_type, subject_id, actor_id, message, changes, metadata, ip_address, user_agent, occurred_at, created_at)
            VALUES
            ({$idValue}:action, :subject_type, :subject_id, :actor_id, :message, :changes, :metadata, :ip_address, :user_agent, :occurred_at, CURRENT_TIMESTAMP)";

        $this->database->statement(
            $sql,
            [
                ...($this->legacyAutoIncrement ? [] : ['id' => $id]),
                'action' => $entry->action,
                'subject_type' => $entry->subjectType,
                'subject_id' => $entry->subjectId !== null
                    ? (string) $entry->subjectId
                    : null,
                'actor_id' => $entry->actorId !== null
                    ? (string) $entry->actorId
                    : null,
                'message' => $entry->message,
                'changes' => json_encode(
                    $entry->changes,
                    JSON_THROW_ON_ERROR,
                ),
                'metadata' => json_encode(
                    $entry->metadata,
                    JSON_THROW_ON_ERROR,
                ),
                'ip_address' => $entry->ipAddress,
                'user_agent' => $entry->userAgent,
                'occurred_at' => $this->legacyAutoIncrement ? $entry->occurredAt : $this->databaseTimestamp($entry->occurredAt),
            ],
        );

        return $this->legacyAutoIncrement ? $this->database->lastInsertId() : $id;
    }

    public function find(int|string $id): ?array
    {
        $sql = $this->driver() === 'sqlsrv'
            ? "SELECT TOP 1 * FROM {$this->table} WHERE id = :id"
            : "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";

        $rows = $this->database->select($sql, ['id' => $id]);

        return isset($rows[0]) ? $this->decode($rows[0]) : null;
    }

    public function recent(int $limit = 100, int $offset = 0): array
    {
        $rows = $this->database->select(
            $this->pagedSql(null, $limit, $offset),
        );

        return array_map(
            fn (array $row) => $this->decode($row),
            $rows,
        );
    }

    public function forSubject(
        string $subjectType,
        int|string $subjectId,
        int $limit = 100,
    ): array {
        $rows = $this->database->select(
            $this->pagedSql(
                'subject_type = :type AND subject_id = :id',
                $limit,
            ),
            [
                'type' => $subjectType,
                'id' => (string) $subjectId,
            ],
        );

        return array_map(
            fn (array $row) => $this->decode($row),
            $rows,
        );
    }

    public function forActor(
        int|string $actorId,
        int $limit = 100,
    ): array {
        $rows = $this->database->select(
            $this->pagedSql('actor_id = :actor_id', $limit),
            ['actor_id' => (string) $actorId],
        );

        return array_map(
            fn (array $row) => $this->decode($row),
            $rows,
        );
    }

    private function pagedSql(
        ?string $where,
        int $limit,
        int $offset = 0,
    ): string {
        $limit = max(1, min($limit, 1000));
        $offset = max(0, $offset);
        $whereSql = $where ? " WHERE {$where}" : '';

        if ($this->driver() === 'sqlsrv') {
            return "SELECT * FROM {$this->table}{$whereSql}"
                . " ORDER BY created_at DESC, id DESC OFFSET {$offset} ROWS"
                . " FETCH NEXT {$limit} ROWS ONLY";
        }

        return "SELECT * FROM {$this->table}{$whereSql}"
            . " ORDER BY created_at DESC, id DESC LIMIT {$limit} OFFSET {$offset}";
    }

    private function ensureSchema(): void
    {
        $sql = match ($this->driver()) {
            'sqlite' => "CREATE TABLE IF NOT EXISTS {$this->table} (
                id VARCHAR(16) PRIMARY KEY,
                action TEXT NOT NULL,
                subject_type TEXT NOT NULL,
                subject_id TEXT NULL,
                actor_id TEXT NULL,
                message TEXT NULL,
                changes TEXT NOT NULL DEFAULT '{}',
                metadata TEXT NOT NULL DEFAULT '{}',
                ip_address TEXT NULL,
                user_agent TEXT NULL,
                occurred_at TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",

            'pgsql' => "CREATE TABLE IF NOT EXISTS {$this->table} (
                id VARCHAR(16) PRIMARY KEY,
                action VARCHAR(191) NOT NULL,
                subject_type VARCHAR(64) NOT NULL,
                subject_id VARCHAR(191) NULL,
                actor_id VARCHAR(191) NULL,
                message TEXT NULL,
                changes JSONB NOT NULL DEFAULT '{}'::jsonb,
                metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
                ip_address VARCHAR(64) NULL,
                user_agent TEXT NULL,
                occurred_at TIMESTAMP NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",

            'sqlsrv' => "IF OBJECT_ID(N'{$this->table}', N'U') IS NULL
                CREATE TABLE {$this->table} (
                    id NVARCHAR(16) PRIMARY KEY,
                    action NVARCHAR(191) NOT NULL,
                    subject_type NVARCHAR(64) NOT NULL,
                    subject_id NVARCHAR(191) NULL,
                    actor_id NVARCHAR(191) NULL,
                    message NVARCHAR(MAX) NULL,
                    changes NVARCHAR(MAX) NOT NULL DEFAULT '{}',
                    metadata NVARCHAR(MAX) NOT NULL DEFAULT '{}',
                    ip_address NVARCHAR(64) NULL,
                    user_agent NVARCHAR(MAX) NULL,
                    occurred_at DATETIME2 NULL,
                    created_at DATETIME2 NOT NULL DEFAULT CURRENT_TIMESTAMP
                )",

            'mysql' => "CREATE TABLE IF NOT EXISTS {$this->table} (
                id VARCHAR(16) NOT NULL PRIMARY KEY,
                action VARCHAR(191) NOT NULL,
                subject_type VARCHAR(64) NOT NULL,
                subject_id VARCHAR(191) NULL,
                actor_id VARCHAR(191) NULL,
                message TEXT NULL,
                changes JSON NOT NULL,
                metadata JSON NOT NULL,
                ip_address VARCHAR(64) NULL,
                user_agent TEXT NULL,
                occurred_at DATETIME(6) NULL,
                created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
                KEY idx_prefab_logs_subject (subject_type, subject_id),
                KEY idx_prefab_logs_actor (actor_id),
                KEY idx_prefab_logs_action (action),
                KEY idx_prefab_logs_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            default => throw new RuntimeException(
                "Unsupported log database driver '{$this->driver()}'.",
            ),
        };

        $this->database->statement($sql);
        $this->ensureIndexes();
    }

    private function databaseTimestamp(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if ($this->driver() === 'sqlite') {
            return $value;
        }

        try {
            return (new DateTimeImmutable($value))
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s.u');
        } catch (\Throwable $e) {
            throw new RuntimeException(
                'Invalid log occurred_at timestamp: ' . $value,
                0,
                $e,
            );
        }
    }

    private function ensureIndexes(): void
    {
        $driver = $this->driver();

        if (in_array($driver, ['sqlite', 'pgsql'], true)) {
            $this->database->statement(
                "CREATE INDEX IF NOT EXISTS idx_{$this->table}_subject"
                . " ON {$this->table}(subject_type, subject_id)",
            );
            $this->database->statement(
                "CREATE INDEX IF NOT EXISTS idx_{$this->table}_actor"
                . " ON {$this->table}(actor_id)",
            );
            $this->database->statement(
                "CREATE INDEX IF NOT EXISTS idx_{$this->table}_action"
                . " ON {$this->table}(action)",
            );
        }
    }

    private function decode(array $row): array
    {
        $row['changes'] = $this->decodeJson(
            $row['changes'] ?? null,
        );
        $row['metadata'] = $this->decodeJson(
            $row['metadata'] ?? null,
        );

        return $row;
    }

    private function decodeJson(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = json_decode(
            (string) $value,
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        return is_array($decoded) ? $decoded : [];
    }

    private function driver(): string
    {
        return $this->database->driver();
    }

    private function assertIdentifier(string $identifier): void
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new RuntimeException(
                "Unsafe SQL identifier: {$identifier}",
            );
        }
    }
}
