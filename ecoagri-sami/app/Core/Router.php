<?php
declare(strict_types=1);

final class Router
{
    public function __construct(private array $routes)
    {
    }

    public function dispatch(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        $base = base_path();

        // Retire le préfixe du projet (ex. /ecoagri) pour obtenir la route applicative.
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }

        // Compatibilité avec les anciennes URL /public/index.php?route=/...
        if (isset($_GET['route']) && is_string($_GET['route'])) {
            $path = $_GET['route'];
        } elseif ($path === '/public/index.php' || $path === '/index.php' || $path === '') {
            $path = '/';
        }

        $path = '/' . trim((string) $path, '/');
        if ($path === '//') {
            $path = '/';
        }

        $handler = $this->routes[$method . ' ' . $path] ?? null;
        if ($handler === null) {
            http_response_code(404);
            (new HomeController())->notFound();
            return;
        }

        [$controller, $action] = $handler;
        if (!class_exists($controller) || !method_exists($controller, $action)) {
            throw new RuntimeException('Route mal configurée : ' . $method . ' ' . $path);
        }

        (new $controller())->$action();
    }
}
