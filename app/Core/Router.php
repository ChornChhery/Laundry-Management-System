<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function add(array|string $methods, array|string $paths, callable|array $handler): void
    {
        foreach ((array) $paths as $path) {
            foreach ((array) $methods as $method) {
                $this->routes[strtoupper($method)][$this->normalize($path)] = $handler;
            }
        }
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = $this->normalize($uri);

        // Relative links in the views break on "/page/" URLs, so redirect to "/page".
        if ($method === 'GET' && $uri !== '/' && $uri !== $path) {
            $query = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
            header('Location: ' . $path . ($query ? '?' . $query : ''), true, 301);
            return;
        }

        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            $alt = str_ends_with($path, '.php') ? substr($path, 0, -4) : $path . '.php';
            $handler = $this->routes[$method][$alt] ?? null;
        }

        if ($handler === null) {
            http_response_code(404);
            echo '404 Not Found';
            return;
        }

        if (is_array($handler)) {
            [$class, $action] = $handler;
            (new $class())->$action();
            return;
        }

        $handler();
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
