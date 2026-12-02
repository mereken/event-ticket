<?php
declare(strict_types=1);

function admin_header(string $title, string $section): array
{
    $user = require_admin();
    render_header($title . ' — админ-панель', 'admin');
    $links = [
        'dashboard' => ['/admin/', 'Обзор'],
        'events'    => ['/admin/events.php', 'События'],
        'bookings'  => ['/admin/bookings.php', 'Заказы'],
        'users'     => ['/admin/users.php', 'Пользователи'],
        'venues'    => ['/admin/venues.php', 'Площадки'],
        'reports'   => ['/admin/reports.php', 'Отчёты'],
    ];
    echo '<div class="admin-bar"><div class="container"><nav class="tabs" aria-label="Разделы админ-панели">';
    foreach ($links as $key => [$href, $label]) {
        echo '<a href="' . e($href) . '"' . ($key === $section ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav></div></div>';
    return $user;
}

/** Безопасная загрузка афиши: проверка размера, реального типа файла и случайное имя. */
function handle_image_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new BookingException('Не удалось загрузить файл (код ' . (int)$file['error'] . ').');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new BookingException('Изображение больше 2 МБ.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        throw new BookingException('Допустимы только изображения JPG, PNG или WebP.');
    }
    $name = 'event-' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dir = ROOT . '/public/uploads';
    if (!is_dir($dir)) { mkdir($dir, 0755, true); }
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new BookingException('Не удалось сохранить файл.');
    }
    return 'uploads/' . $name;
}

function admin_pagination(array $res): void
{
    render_pagination($res['page'], $res['pages']);
}
