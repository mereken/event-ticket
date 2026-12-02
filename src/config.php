<?php
declare(strict_types=1);

/** Читает переменную окружения; при локальной разработке подхватывает файл .env из корня проекта. */
function env(string $key, ?string $default = null): ?string
{
    static $dotenv = null;
    if ($dotenv === null) {
        $dotenv = [];
        $file = dirname(__DIR__) . '/.env';
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $dotenv[trim($k)] = trim($v, " \t\"'");
            }
        }
    }
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    return $dotenv[$key] ?? $default;
}
