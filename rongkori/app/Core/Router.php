<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Clean MVC Router supporting parameterized routes and middleware.
 */
final class Router
{
    private array $routes = [];

    public function get(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    private function add(string $method, string $pattern, array|callable $handler, array $middleware): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '') {
            $normalized = '/';
        }

        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $regex . '$#u';

        $this->routes[] = [
            'method'     => $method,
            'pattern'    => $normalized,
            'regex'      => $regex,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches) === 1) {
                $params = array_filter($matches, static fn($k) => is_string($k), ARRAY_FILTER_USE_KEY);

                foreach ($route['middleware'] as $mwClass) {
                    $mw = new $mwClass();
                    if (method_exists($mw, 'handle')) {
                        $mw->handle($request);
                    }
                }

                $handler = $route['handler'];
                if (is_callable($handler)) {
                    $handler($request, $params);
                    return;
                }

                [$controllerClass, $action] = $handler;
                $controller = new $controllerClass();
                $controller->$action($request, $params);
                return;
            }
        }

        Response::abort(404);
    }
}
