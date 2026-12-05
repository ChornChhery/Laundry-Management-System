<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(string $key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require APP_PATH . '/Config/config.php';
    }
    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function public_path(string $path = ''): string
{
    $base = defined('PUBLIC_PATH') ? PUBLIC_PATH : dirname(APP_PATH) . '/public';
    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function asset(string $path): string
{
    return 'assets/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit();
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}
