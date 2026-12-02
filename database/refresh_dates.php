<?php
declare(strict_types=1);
/**
 * Сдвигает даты ВСЕХ событий так, чтобы демо-афиша снова была «свежей»
 * (ближайшее событие — через 2 дня от сегодня, как в seed.sql). Заказы и билеты не затрагиваются.
 *   php database/refresh_dates.php            — автоматически
 *   php database/refresh_dates.php --days=14  — сдвинуть на заданное число дней
 * Только для демонстрационных данных!
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';

$pdo = db();
$days = null;
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--days=(-?\d+)$/', $a, $m)) { $days = (int)$m[1]; }
}
if ($days === null) {
    // опорные события — исходные 30 будущих (id 1..30): самое раннее должно быть через 2 дня
    $ref = $pdo->query("SELECT MIN(starts_at::date) FROM events WHERE id <= 30")->fetchColumn();
    if (!$ref) { $ref = $pdo->query("SELECT MIN(starts_at::date) FROM events")->fetchColumn(); }
    if (!$ref) { echo "Событий нет.\n"; exit(0); }
    $days = (int)$pdo->query("SELECT (CURRENT_DATE + 2) - DATE '$ref'")->fetchColumn();
}
if ($days === 0) { echo "Даты уже актуальны.\n"; exit(0); }
$st = $pdo->prepare("UPDATE events SET starts_at = starts_at + make_interval(days => :d)");
$st->bindValue('d', $days, PDO::PARAM_INT);
$st->execute();
echo "Сдвинуто событий: {$st->rowCount()}, на $days дн.\n";
