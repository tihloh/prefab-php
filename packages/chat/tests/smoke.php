<?php
declare(strict_types=1);
spl_autoload_register(static function (string $class): void {
    $prefix = 'Tihloh\\Prefab\\Chat\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});
use Tihloh\Prefab\Chat\ChatManager;
use Tihloh\Prefab\Chat\Stores\InMemoryChatStore;

function check(bool $ok): void { if (!$ok) throw new RuntimeException('Check failed.'); }
function rejects(callable $fn, string $type): void {
    try { $fn(); } catch (Throwable $e) { check($e instanceof $type); return; }
    throw new RuntimeException('Expected rejection.');
}
$chat = new ChatManager(new InMemoryChatStore());
$id = $chat->create([['id'=>'customer:1','role'=>'human'],['id'=>'support:bot','role'=>'bot']]);
$m = $chat->send($id, 'customer:1', 'Help', 'r1');
check($m['id'] === 1);
check($chat->send($id, 'customer:1', 'Help', 'r1') === $m);
rejects(fn() => $chat->send($id, 'customer:1', 'Changed', 'r1'), RuntimeException::class);
check($chat->unread($id, 'customer:1') === 0);
check($chat->unread($id, 'support:bot') === 1);
$chat->send($id, 'support:bot', 'Hello', 'r1');
check(count($chat->history($id, 'customer:1', 1, 1)) === 1);
check($chat->unread($id, 'customer:1') === 1);
$chat->markRead($id, 'customer:1', 2);
$chat->markRead($id, 'customer:1', 1);
check($chat->unread($id, 'customer:1') === 0);
rejects(fn() => $chat->markRead($id, 'customer:1', 999), RuntimeException::class);
rejects(fn() => $chat->history($id, 'other'), RuntimeException::class);
rejects(fn() => $chat->send($id, 'other', 'No', 'x'), RuntimeException::class);
rejects(fn() => $chat->send($id, 'customer:1', '', 'x'), InvalidArgumentException::class);
$chat->send($id, 'customer:1', '', 'r2', ['file:1']);
check($chat->history($id, 'support:bot', 2)[0]['attachments'] === ['file:1']);
echo "PASS: chat messages, membership, read cursors, attachments and retries\n";
