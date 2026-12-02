<?php
require_once __DIR__ . '/../src/bootstrap.php';
http_response_code(404);
render_error_page(404, 'Страница не найдена', 'Такой страницы нет. Возможно, ссылка устарела или введена с ошибкой.');
