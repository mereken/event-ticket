<?php
require_once __DIR__ . '/../../src/bootstrap.php';

// Только для администратора: данные для графика на дашборде.
api_require_admin();
$range = report_range(get('from') ?: null, get('to') ?: null);
$rows = report_revenue_by_month($range['from'], $range['to']);
json_out([
    'ok'     => true,
    'from'   => $range['from'],
    'to'     => $range['to'],
    'months' => array_map(fn($r) => ['month' => $r['month'], 'orders' => (int)$r['orders'], 'revenue' => (float)$r['revenue']], $rows),
]);
