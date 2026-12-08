<?php

declare(strict_types=1);

use Tihloh\Prefab\Core\Database\DatabaseManager;
use Tihloh\Prefab\ExtendedDatabaseInterface;
use Tihloh\Prefab\PdoDatabaseAdapter;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$check = static function (bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
};

$database = new DatabaseManager([
    'default' => 'main',
    'connections' => [
        'main' => ['driver' => 'sqlite', 'database' => ':memory:'],
        'other' => ['driver' => 'sqlite', 'database' => ':memory:'],
    ],
]);
$adapter = new PdoDatabaseAdapter($database->pdo());
$check($database instanceof ExtendedDatabaseInterface && $adapter instanceof ExtendedDatabaseInterface, 'extended contract');
$check($database->statement('CREATE TABLE items (id INTEGER PRIMARY KEY, value TEXT NULL)'), 'statement bool');
$check($database->affectingStatement('INSERT INTO items VALUES (?, ?)', [1, 'a']) === 1, 'insert count');
$check($adapter->affectingStatement('UPDATE items SET value=? WHERE id=?', ['b', 1]) === 1, 'adapter update count');
$check($database->affectingStatement('DELETE FROM items WHERE id=?', [99]) === 0, 'zero affected');
$check($database->selectOne('SELECT * FROM items WHERE id=?', [1])['value'] === 'b', 'one row');
$check($adapter->selectOne('SELECT * FROM items WHERE id=?', [99]) === null, 'missing row');
$check($database->scalar('SELECT NULL') === null, 'SQL null');
$check($database->scalar('SELECT 0') === 0, 'numeric zero');
$check($adapter->scalar("SELECT ''") === '', 'empty string');
$check($adapter->scalar('SELECT id FROM items WHERE id=99') === false, 'missing scalar');
$check($database->scalar('SELECT 42', [], 'other') === 42, 'named connection');
$check(!$database->inTransaction(), 'not in transaction');

$database->transaction(function ($db, $pdo) use ($check, $adapter): void {
    $check($db->inTransaction() && $adapter->inTransaction() && $db->pdo() === $pdo, 'same PDO');
    $db->affectingStatement('INSERT INTO items VALUES (2, NULL)');
    try {
        $adapter->transaction(function ($a): void {
            $a->affectingStatement('INSERT INTO items VALUES (3, NULL)');
            throw new DomainException('inner failure');
        });
        throw new LogicException('Expected inner rollback');
    } catch (DomainException $e) {}
    $check($db->scalar('SELECT id FROM items WHERE id=3') === false, 'inner rollback');
    $db->transaction(fn () => $db->affectingStatement('INSERT INTO items VALUES (4, NULL)'));
});
$check($database->scalar('SELECT COUNT(*) FROM items') === 3, 'outer commit and inner success');
try {
    $database->transaction(function ($db): void {
        $db->transaction(fn () => $db->affectingStatement('INSERT INTO items VALUES (5, NULL)'));
        throw new DomainException('outer failure');
    });
    throw new LogicException('Expected outer rollback');
} catch (DomainException $e) {}
$check($database->scalar('SELECT id FROM items WHERE id=5') === false, 'outer rollback');
$check(!$database->inTransaction(), 'transaction closed');

$tries = 0;
$result = $database->transaction(function ($db) use (&$tries): string {
    $tries++;
    $db->affectingStatement('INSERT INTO items VALUES (6, NULL)');
    if ($tries === 1) {
        $e = new PDOException('simulated serialization failure');
        $e->errorInfo = ['40001', 0, 'fixture'];
        throw $e;
    }
    return 'ok';
}, attempts: 2);
$check($result === 'ok' && $tries === 2 && $database->scalar('SELECT COUNT(*) FROM items WHERE id=6') === 1, 'explicit retry');
try {
    $database->transaction(fn () => $database->transaction(fn () => null, attempts: 2));
    throw new LogicException('Expected nested retry rejection');
} catch (InvalidArgumentException $e) {}
$check(!$database->inTransaction(), 'invalid nested retry rolled back');

$database->pdo()->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
$check($database->statement('UPDATE missing_table SET x=1') === false, 'legacy statement false');
try {
    $database->affectingStatement('UPDATE missing_table SET x=1');
    throw new LogicException('Expected error, not zero');
} catch (PDOException $e) {}
$database->pdo()->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "Prefab database API checks OK\n";
