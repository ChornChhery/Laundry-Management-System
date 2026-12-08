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

        ob_start();
        require $file;
        $html = (string) ob_get_clean();

        $token = htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8');
        $meta = '<meta name="csrf-token" content="' . $token . '">';
        $assetVersion = static function (string $path): string {
            $full = APP_PATH . '/../public' . $path;
            return is_file($full) ? '?v=' . filemtime($full) : '';
        };

        $style = '<link rel="stylesheet" href="/assets/css/app-refresh.css' . $assetVersion('/assets/css/app-refresh.css') . '">' . "\n    "
            . '<link rel="stylesheet" href="/assets/css/responsive.css' . $assetVersion('/assets/css/responsive.css') . '">';
        $script = '<script src="/assets/js/app-shell.js' . $assetVersion('/assets/js/app-shell.js') . '" defer></script>' . "\n    " . '<script>(function(){var m=document.querySelector(\'meta[name="csrf-token"]\');if(!m){return;}var f=window.fetch;window.fetch=function(input,init){init=init||{};var method=(init.method||"GET").toUpperCase();if(method==="POST"){init.headers=new Headers(init.headers||{});init.headers.set("X-CSRF-Token",m.getAttribute("content"));}return f.call(this,input,init);};})();</script>';

        if (stripos($html, '<head>') !== false) {
            $html = preg_replace('/<head>/i', '<head>' . "\n    " . $meta, $html, 1) ?? $html;
        } else {
            $html = $meta . $html;
        }

        if (stripos($html, '</head>') !== false) {
            $html = preg_replace('/<\/head>/i', $style . "\n" . $script . "\n</head>", $html, 1) ?? $html;
        } else {
            $html .= $style . $script;
        }

        echo $html;
    }
}
