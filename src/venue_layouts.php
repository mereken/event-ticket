<?php
declare(strict_types=1);

/**
 * Типы рассадки:
 * - none   : без мест (продажа по количеству билетов)
 * - hall   : классический зал со сценой (ряды + места в ряду)
 * - tables : столики для клубов/вечеринок (столик = row_no, место за столом = seat_no)
 * - arena  : круговая / секторная рассадка для стадионов и арен
 */
function venue_layout_profiles(): array
{
    return [
        'none_small' => [
            'label'       => 'Без мест (камерная / квест / парк)',
            'layout_type' => 'none',
            'capacity'    => 100,
            'rows'        => null,
            'per_row'     => null,
            'vip_rows'    => null,
        ],
        'none_open' => [
            'label'       => 'Без мест (открытая площадка / площадь)',
            'layout_type' => 'none',
            'capacity'    => 1500,
            'rows'        => null,
            'per_row'     => null,
            'vip_rows'    => null,
        ],
        'hall_tuz' => [
            'label'       => 'Зал со сценой (100 мест: 10×10, 2 VIP-ряда)',
            'layout_type' => 'hall',
            'capacity'    => 100,
            'rows'        => 10,
            'per_row'     => 10,
            'vip_rows'    => 2,
        ],
        'hall_theater' => [
            'label'       => 'Большой зал со сценой (240 мест: 15×16, 3 VIP-ряда)',
            'layout_type' => 'hall',
            'capacity'    => 240,
            'rows'        => 15,
            'per_row'     => 16,
            'vip_rows'    => 3,
        ],
        'tables_jazz' => [
            'label'       => 'Столики (80 мест: 20 столов по 4 места, 5 VIP-столов)',
            'layout_type' => 'tables',
            'capacity'    => 80,
            'rows'        => 20,
            'per_row'     => 4,
            'vip_rows'    => 5,
        ],
        'tables_club' => [
            'label'       => 'Столики (120 мест: 24 стола по 5 мест, 6 VIP-столов)',
            'layout_type' => 'tables',
            'capacity'    => 120,
            'rows'        => 24,
            'per_row'     => 5,
            'vip_rows'    => 6,
        ],
        'arena_ring' => [
            'label'       => 'Круговая / Арена (360 мест: 12 колец по 30 мест, 3 VIP)',
            'layout_type' => 'arena',
            'capacity'    => 360,
            'rows'        => 12,
            'per_row'     => 30,
            'vip_rows'    => 3,
        ],
        'arena_stadium' => [
            'label'       => 'Большая арена / Стадион (600 мест: 20 колец по 30 мест, 4 VIP)',
            'layout_type' => 'arena',
            'capacity'    => 600,
            'rows'        => 20,
            'per_row'     => 30,
            'vip_rows'    => 4,
        ],
    ];
}

/**
 * Готовые площадки Алматы с привязкой к шаблонам и дублированием похожих схем.
 */
function venue_seed_catalog(): array
{
    $profiles = venue_layout_profiles();
    $presets = [
        'ТЮЗ им. Сац'             => ['profile' => 'hall_tuz',      'address' => 'пр. Абылай хана, 38'],
        'Театр «Жас Сахна»'      => ['profile' => 'hall_tuz',      'address' => 'пр. Абылай хана, 59'],
        'КазНТОБ им. Абая'       => ['profile' => 'hall_theater',  'address' => 'ул. Кабанбай батыра, 110'],
        'Театр им. Ауэзова'       => ['profile' => 'hall_theater',  'address' => 'пр. Абая, 103'],
        'Театр им. Лермонтова'     => ['profile' => 'hall_theater',  'address' => 'пр. Абая, 43'],
        'Казахская филармония'   => ['profile' => 'hall_theater',  'address' => 'ул. Калдаякова, 35'],
        'Дом Школьников'         => ['profile' => 'hall_tuz',      'address' => 'ул. Толе би, 125'],

        'Джаз-клуб «Алатау»'     => ['profile' => 'tables_jazz',   'address' => 'ул. Зенкова, 24'],
        'Stand Up Club'          => ['profile' => 'tables_jazz',   'address' => 'ул. Кунаева, 32'],
        'Stand Up Camp'          => ['profile' => 'tables_club',   'address' => 'пр. Достык, 91'],
        'Comedy Club Almaty'     => ['profile' => 'tables_club',   'address' => 'пр. Назарбаева, 223'],
        'The Barley'             => ['profile' => 'tables_jazz',   'address' => 'ул. Жибек Жолы, 115'],

        'Halyk Arena'            => ['profile' => 'arena_stadium', 'address' => 'Кульджинский тракт, 2Д'],
        'Almaty Arena'           => ['profile' => 'arena_stadium', 'address' => 'мкр. Нуркент, 7'],
        'Центральный стадион'    => ['profile' => 'arena_stadium', 'address' => 'пр. Абая, 48'],
        'Дворец Спорта'          => ['profile' => 'arena_ring',    'address' => 'пр. Абая, 44'],
        'Цирк Алматы'            => ['profile' => 'arena_ring',    'address' => 'пр. Абая, 50'],

        'R-Quest'                => ['profile' => 'none_small',    'address' => 'ул. Шевченко, 90'],
        'Art Shelter Bunker'     => ['profile' => 'none_small',    'address' => 'ул. Досмухамедова, 65'],
        'Almaty Museum of Arts'  => ['profile' => 'none_small',    'address' => 'ул. Сатпаева, 30А'],
        'Mega Center'            => ['profile' => 'none_open',     'address' => 'ул. Розыбакиева, 247А'],
        'Дэ Кул'                 => ['profile' => 'none_open',     'address' => 'пр. Абая, 150'],
        'Парк Горького'          => ['profile' => 'none_open',     'address' => 'ул. Гоголя, 1'],
        'Парк Первого Президента'=> ['profile' => 'none_open',     'address' => 'пр. аль-Фараби'],
        'пл. Республики'         => ['profile' => 'none_open',     'address' => 'ул. Сатпаева, 15'],
    ];

    $out = [];
    foreach ($presets as $name => $info) {
        $p = $profiles[$info['profile']] ?? $profiles['none_small'];
        $out[$name] = [
            'name'        => $name,
            'city'        => 'Алматы',
            'address'     => $info['address'],
            'layout_type' => $p['layout_type'],
            'capacity'    => $p['capacity'],
            'rows'        => $p['rows'],
            'per_row'     => $p['per_row'],
            'vip_rows'    => $p['vip_rows'],
        ];
    }
    return $out;
}

function venue_layout_type_labels(): array
{
    return [
        'none'   => 'Без мест',
        'hall'   => 'Зал со сценой',
        'tables' => 'Столики',
        'arena'  => 'Круговая / Арена',
    ];
}

function normalize_layout_type(?string $type): string
{
    return in_array($type, ['none', 'hall', 'tables', 'arena'], true) ? $type : 'none';
}

function format_seat_label(string $layoutType, int $rowNo, int $seatNo): string
{
    return match (normalize_layout_type($layoutType)) {
        'tables' => 'Стол ' . $rowNo . ', место ' . $seatNo,
        'arena'  => 'Кольцо ' . $rowNo . ', место ' . $seatNo,
        'hall'   => 'Ряд ' . $rowNo . ', место ' . $seatNo,
        default  => 'Место ' . $rowNo . '-' . $seatNo,
    };
}