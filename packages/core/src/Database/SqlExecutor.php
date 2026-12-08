<?php

declare(strict_types=1);

namespace Tihloh\Prefab\Core\Database;

use PDO;
use PDOException;
use PDOStatement;

/** Internal raw SQL execution shared by Core's manager and adapters. */
final class SqlExecutor
{
    public static function execute(PDO $pdo, string $sql, array $bindings): PDOStatement
    {
        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            throw new PDOException('Database statement preparation failed.');
        }
        if (!$stmt->execute($bindings)) {
            throw new PDOException('Database statement execution failed.');
        }
        return $stmt;
    }

    public static function statement(PDO $pdo, string $sql, array $bindings): bool
    {
        $stmt = $pdo->prepare($sql);
        return $stmt !== false && $stmt->execute($bindings);
    }

    public static function one(PDO $pdo, string $sql, array $bindings): ?array
    {
        $stmt = self::execute($pdo, $sql, $bindings);
        try {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row === false ? null : $row;
        } finally {
            $stmt->closeCursor();
        }
    }

    public static function scalar(PDO $pdo, string $sql, array $bindings): mixed
    {
        $row = self::one($pdo, $sql, $bindings);
        return $row === null ? false : reset($row);
    }
}
