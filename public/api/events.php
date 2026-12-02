<?php
require_once __DIR__ . '/../../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    json_fail('Метод не поддерживается.', 405);
}
$user = layout_user();
$uid = $user ? (int)$user['id'] : 0;

$f = [
    'q'         => mb_substr(get('q'), 0, 80),
    'category'  => get('category'),
    'when'      => in_array(get('when'), ['upcoming', 'past', 'all'], true) ? get('when') : 'upcoming',
    'date_from' => get('date_from'),
    'date_to'   => get('date_to'),
    'price_min' => get('price_min'),
    'price_max' => get('price_max'),
    'available' => get('available') === '1' ? 1 : 0,
    'sort'      => get('sort'),
    'page'      => int_param(get('page', '1'), 1),
];
if (!empty($_GET['fav']) && $uid > 0) { $f['fav'] = 1; }

$res = events_search($f, $uid);
$items = array_map(function (array $e): array {
    return [
        'id'            => (int)$e['id'],
        'title'         => $e['title'],
        'url'           => '/event.php?id=' . (int)$e['id'],
        'image'         => image_url($e['image'], $e['category_slug']),
        'category'      => $e['category_name'],
        'venue'         => $e['venue_name'],
        'starts_at'     => date('c', strtotime($e['starts_at'])),
        'date_label'    => fmt_datetime($e['starts_at']),
        'age'           => age_label((int)$e['age_limit']),
        'min_price'     => $e['min_price'],
        'price_label'   => $e['min_price'] !== null ? 'от ' . money($e['min_price']) : '—',
        'available'     => $e['available'],
        'sold_total'    => $e['sold_total'],
        'is_past'       => (bool)$e['is_past'],
        'rating'        => $e['rating'],
        'is_fav'        => (bool)$e['is_fav'],
    ];
}, $res['items']);

json_out([
    'ok'       => true,
    'total'    => $res['total'],
    'page'     => $res['page'],
    'pages'    => $res['pages'],
    'items'    => $items,
]);
