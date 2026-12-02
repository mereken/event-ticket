<?php
require_once __DIR__ . '/../src/bootstrap.php';
http_response_code(403);
render_error_page(403, 'Доступ запрещён', 'У вас нет прав для просмотра этой страницы.');
