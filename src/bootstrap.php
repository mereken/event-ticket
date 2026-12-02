<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('MAX_TICKETS_PER_ORDER', 10);
define('CANCEL_DEADLINE_HOURS', 2);
define('PER_PAGE', 9);

require_once __DIR__ . '/config.php';
date_default_timezone_set('Asia/Almaty');

if (env('APP_DEBUG', '0') === '1') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/venue_layouts.php';
require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/booking_service.php';
require_once __DIR__ . '/reports.php';
require_once __DIR__ . '/admin_ui.php';
require_once __DIR__ . '/layout.php';

set_exception_handler(function (Throwable $e): void {
    error_log('[eventtix] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (is_api_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Внутренняя ошибка сервера. Попробуйте позже.'], JSON_UNESCAPED_UNICODE);
    } else {
        render_error_page(500, 'Что-то пошло не так', 'На сервере произошла ошибка. Мы уже знаем о ней — попробуйте обновить страницу чуть позже.');
    }
    exit;
});

session_boot();