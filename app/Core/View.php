<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    public static function render(string $page, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $file = APP_PATH . '/Views/pages/' . $page . '.php';
        if (!is_file($file)) {
            http_response_code(404);
            echo 'View not found: ' . htmlspecialchars($page, ENT_QUOTES, 'UTF-8');
            return;
        }
        require $file;
    }
}
