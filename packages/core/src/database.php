<?php

namespace Tihloh\Prefab;

use PDO;
use Tihloh\Prefab\Core\Database\SqlExecutor;
use Tihloh\Prefab\Core\Database\TransactionRunner;

if (!interface_exists(DatabaseInterface::class, false)) {
    interface DatabaseInterface
    {
        public function select(string $sql, array $bindings = []): array;
        public function statement(string $sql, array $bindings = []): bool;
        public function transaction(callable $callback): mixed;
        public function driver(): string;
        public function lastInsertId(?string $name = null): string|false;
        public function pdo(): PDO;
    }
}

// Additive contract: existing third-party DatabaseInterface implementations remain valid.
if (!interface_exists(ExtendedDatabaseInterface::class, false)) {
    interface ExtendedDatabaseInterface extends DatabaseInterface
    {
        public function selectOne(string $sql, array $bindings = []): ?array;
        public function scalar(string $sql, array $bindings = []): mixed;
        public function affectingStatement(string $sql, array $bindings = []): int;
        public function inTransaction(): bool;
    }
}

if (!class_exists(PdoDatabaseAdapter::class, false)) {
    final class PdoDatabaseAdapter implements ExtendedDatabaseInterface
    {
        private string $ownerModule;

        /** @var PDO|\Closure */
        private PDO|\Closure $connection;

        public function __construct(PDO|\Closure $connection, ?string $ownerModule = null)
        {
            $this->connection = $connection;
            $this->ownerModule = $ownerModule ?? $this->detectOwnerModule();
        }

        private function connection(): PDO
        {
            if ($this->connection instanceof PDO) {
                return $this->connection;
            }
            $pdo = ($this->connection)();
            if (!$pdo instanceof PDO) {
                throw new \RuntimeException('Database connection resolver must return a PDO instance.');
            }
            $this->connection = $pdo;
            return $pdo;
        }

        public function select(string $sql, array $bindings = []): array
        {
            $context = $this->sqlContext($sql, $bindings, 'select');
            return PrefabRuntime::traceCall('database', 'select', $context, function () use ($sql, $bindings): array {
                PrefabRuntime::traceStep('database.sql', ['sql' => $sql]);
                $statement = SqlExecutor::execute($this->connection(), $sql, $bindings);
                $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
                PrefabRuntime::traceStep('database.rows', ['rows' => count($rows)]);
                return $rows;
            });
        }

        public function statement(string $sql, array $bindings = []): bool
        {
            $context = $this->sqlContext($sql, $bindings);
            return PrefabRuntime::traceCall('database', $context['operation'], $context, function () use ($sql, $bindings): bool {
                PrefabRuntime::traceStep('database.sql', ['sql' => $sql]);
                $statement = $this->connection()->prepare($sql);
                if ($statement === false) return false;
                $ok = $statement->execute($bindings);
                if ($ok) PrefabRuntime::traceStep('database.affected', ['rows' => $statement->rowCount()]);
                return $ok;
            });
        }

        public function selectOne(string $sql, array $bindings = []): ?array
        {
            return PrefabRuntime::traceCall('database', 'selectOne', $this->sqlContext($sql, $bindings, 'select'), fn (): ?array =>
                SqlExecutor::one($this->connection(), $sql, $bindings));
        }

        public function scalar(string $sql, array $bindings = []): mixed
        {
            return PrefabRuntime::traceCall('database', 'scalar', $this->sqlContext($sql, $bindings, 'select'), fn (): mixed =>
                SqlExecutor::scalar($this->connection(), $sql, $bindings));
        }

        public function affectingStatement(string $sql, array $bindings = []): int
        {
            $context = $this->sqlContext($sql, $bindings);
            return PrefabRuntime::traceCall('database', 'affectingStatement', $context, function () use ($sql, $bindings): int {
                $rows = SqlExecutor::execute($this->connection(), $sql, $bindings)->rowCount();
                PrefabRuntime::traceStep('database.affected', ['rows' => $rows]);
                return $rows;
            });
        }

        public function inTransaction(): bool
        {
            return $this->connection()->inTransaction();
        }

        public function transaction(callable $callback, int $attempts = 1): mixed
        {
            return PrefabRuntime::traceCall('database', 'transaction', ['owner_module' => $this->ownerModule], fn (): mixed =>
                TransactionRunner::run($this->connection(), fn () => $callback($this), $attempts));
        }

        public function driver(): string
        {
            $driver = strtolower((string)$this->connection()->getAttribute(PDO::ATTR_DRIVER_NAME));
            return $driver === 'dblib' ? 'sqlsrv' : $driver;
        }

        public function lastInsertId(?string $name = null): string|false
        {
            return $this->connection()->lastInsertId($name);
        }

        public function pdo(): PDO
        {
            return $this->connection();
        }

        private function sqlContext(string $sql, array $bindings, ?string $operation = null): array
        {
            $operation ??= $this->operation($sql);
            $context = [
                'owner_module' => $this->ownerModule,
                'operation' => $operation,
                'bindings' => count($bindings),
            ];

            $table = $this->table($sql, $operation);
            if ($table !== null) $context['table'] = $table;

            return $context;
        }

        /** Identify the Prefab module that created this internal adapter. */
        private function detectOwnerModule(): string
        {
            foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 16) as $frame) {
                $class = (string)($frame['class'] ?? '');
                if (preg_match('/^Tihloh\\\\Prefab\\\\(Database|Users|Auth|Permissions|Logs|Routes|Input|Files|Messaging|Notifications)\\\\/i', $class, $match)) {
                    return strtolower($match[1]);
                }
            }
            return 'database';
        }

        private function operation(string $sql): string
        {
            $verb = strtolower((string)preg_replace('/^\s*([a-z]+).*$/is', '$1', $sql));
            return match ($verb) {
                'select' => 'select',
                'insert' => 'insert',
                'update' => 'update',
                'delete' => 'delete',
                default => 'statement',
            };
        }

        private function table(string $sql, string $operation): ?string
        {
            $patterns = match ($operation) {
                'insert' => ['/\binsert\s+into\s+[`"\[]?([a-z0-9_.-]+)/i'],
                'update' => ['/\bupdate\s+[`"\[]?([a-z0-9_.-]+)/i'],
                'delete' => ['/\bdelete\s+from\s+[`"\[]?([a-z0-9_.-]+)/i'],
                'select' => ['/\bfrom\s+[`"\[]?([a-z0-9_.-]+)/i'],
                default => [],
            };

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $sql, $match)) {
                    return rtrim($match[1], '`"]');
                }
            }
            return null;
        }
    }
}

// Temporary migration aliases for applications upgrading from prefab-database.
if (!class_exists('Tihloh\\Prefab\\Database\\Services\\DatabaseManager', false)) {
    class_alias(\Tihloh\Prefab\Core\Database\DatabaseManager::class, 'Tihloh\\Prefab\\Database\\Services\\DatabaseManager');
}

if (!class_exists('Tihloh\\Prefab\\Database\\Services\\QueryBuilder', false)) {
    class_alias(\Tihloh\Prefab\Core\Database\QueryBuilder::class, 'Tihloh\\Prefab\\Database\\Services\\QueryBuilder');
}
