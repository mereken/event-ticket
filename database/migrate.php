<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';

$args = array_slice($argv, 1);
$pdo = db();

if (in_array('--if-empty', $args, true)) {
    $exists = $pdo->query("SELECT to_regclass('public.users') IS NOT NULL")->fetchColumn();
    if ($exists) {
        echo "База уже инициализирована — пропускаем миграцию.\n";
        exit(0);
    }
}

$run = function (string $file) use ($pdo): void {
    $sql = file_get_contents(__DIR__ . '/' . $file);
    if ($sql === false) { fwrite(STDERR, "Не найден файл $file\n"); exit(1); }
    $pdo->exec($sql);
    echo "OK: $file\n";
};

try {
    if (!in_array('--seed-only', $args, true)) { $run('schema.sql'); }
    if (!in_array('--no-seed', $args, true))   { $run('seed.sql'); }
} catch (PDOException $e) {
    fwrite(STDERR, 'Ошибка миграции: ' . $e->getMessage() . "\n");
    exit(1);
}
echo "Готово. Тестовые аккаунты: admin@example.kz / Admin123!  и  user@example.kz / User12345\n";
