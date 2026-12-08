<?php

declare(strict_types=1);

namespace Tihloh\Prefab\Core\Database;

use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/** Internal transaction execution shared by manager and adapter instances. */
final class TransactionRunner
{
    public static function run(PDO $pdo, callable $callback, int $attempts = 1): mixed
    {
        if ($attempts < 1) {
            throw new InvalidArgumentException('Transaction attempts must be at least one.');
        }
        if ($pdo->inTransaction()) {
            if ($attempts !== 1) {
                throw new InvalidArgumentException('Retries are only supported for outermost transactions.');
            }
            return self::nested($pdo, $callback);
        }
        for ($attempt = 1; ; $attempt++) {
            if (!$pdo->beginTransaction()) {
                throw new RuntimeException('Unable to begin database transaction.');
            }
            try {
                $result = $callback();
            } catch (Throwable $e) {
                self::rollback($pdo, $e);
                // Retry only known transaction-abort errors from the callback, never ambiguous commit failures.
                if ($attempt < $attempts && self::retryable($e)) {
                    continue;
                }
                throw $e;
            }
            try {
                if (!$pdo->inTransaction() || !$pdo->commit()) {
                    throw new RuntimeException('Unable to commit database transaction.');
                }
                return $result;
            } catch (Throwable $e) {
                self::rollback($pdo, $e);
                throw $e;
            }
        }
    }

    private static function nested(PDO $pdo, callable $callback): mixed
    {
        $driver = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        $sqlServer = in_array($driver, ['sqlsrv', 'dblib'], true);
        if (!$sqlServer && !in_array($driver, ['mysql', 'pgsql', 'sqlite'], true)) {
            throw new RuntimeException('Nested transactions are not supported for this driver.');
        }
        $name = 'prefab_' . bin2hex(random_bytes(8));
        self::command($pdo, ($sqlServer ? 'SAVE TRANSACTION ' : 'SAVEPOINT ') . $name);
        try {
            $result = $callback();
            if (!$pdo->inTransaction()) {
                throw new RuntimeException('Database transaction ended inside nested callback.');
            }
            if (!$sqlServer) self::command($pdo, 'RELEASE SAVEPOINT ' . $name);
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                try {
                    self::command($pdo, ($sqlServer ? 'ROLLBACK TRANSACTION ' : 'ROLLBACK TO SAVEPOINT ') . $name);
                    if (!$sqlServer) self::command($pdo, 'RELEASE SAVEPOINT ' . $name);
                } catch (Throwable $cleanup) {
                    // Fail closed: a broken savepoint cannot safely allow the outer transaction to commit.
                    self::rollback($pdo, $e);
                    throw new RuntimeException('Savepoint rollback failed; outer transaction aborted.', 0, $e);
                }
            }
            throw $e;
        }
    }

    private static function command(PDO $pdo, string $sql): void
    {
        if ($pdo->exec($sql) === false) {
            throw new RuntimeException('Database savepoint command failed.');
        }
    }

    private static function rollback(PDO $pdo, Throwable $cause): void
    {
        try {
            if ($pdo->inTransaction() && !$pdo->rollBack()) {
                throw new RuntimeException('Rollback returned false.');
            }
        } catch (Throwable $cleanup) {
            throw new RuntimeException('Database rollback failed.', 0, $cause);
        }
    }

    private static function retryable(Throwable $e): bool
    {
        if (!$e instanceof PDOException) return false;
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());
        return in_array($state, ['40001', '40P01'], true);
    }
}
