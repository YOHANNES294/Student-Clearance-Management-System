<?php

namespace App;

use App\Helpers\Request;
use App\Helpers\Response;
use RuntimeException;

class Router
{
    private static array $routes = [];
    private static array $middlewareAliases = [
        'auth' => \App\Middleware\AuthMiddleware::class,
        'guest' => \App\Middleware\GuestMiddleware::class,
        'role' => \App\Middleware\RoleMiddleware::class,
        'csrf' => \App\Middleware\CsrfMiddleware::class,
    ];

    public static function get(string $path, array|callable $handler): RouteRegistration
    {
        return self::addRoute('GET', $path, $handler);
    }

    public static function post(string $path, array|callable $handler): RouteRegistration
    {
        return self::addRoute('POST', $path, $handler);
    }

    public static function put(string $path, array|callable $handler): RouteRegistration
    {
        return self::addRoute('PUT', $path, $handler);
    }

    public static function delete(string $path, array|callable $handler): RouteRegistration
    {
        return self::addRoute('DELETE', $path, $handler);
    }

    private static function addRoute(string $method, string $path, array|callable $handler): RouteRegistration
    {
        $normalizedPath = '/' . trim($path, '/');
        $registration = new RouteRegistration($method, $normalizedPath, $handler);
        self::$routes[] = $registration;
        return $registration;
    }

    public static function dispatch(Request $request): void
    {
        $method = $request->getMethod();
        $path = $request->getPath();

        foreach (self::$routes as $route) {
            if ($route->getMethod() !== $method) {
                continue;
            }

            $pattern = self::compilePattern($route->getPath());
            if (preg_match($pattern, $path, $matches)) {
                // Filter string keys for route parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Run middlewares
                foreach ($route->getMiddlewares() as $middlewareDef) {
                    self::runMiddleware($middlewareDef, $request);
                }

                $handler = $route->getHandler();
                if (is_callable($handler)) {
                    call_user_func_array($handler, array_merge([$request], $params));
                    return;
                }

                if (is_array($handler) && count($handler) === 2) {
                    [$controllerClass, $actionMethod] = $handler;
                    if (!class_exists($controllerClass)) {
                        throw new RuntimeException("Controller [{$controllerClass}] not found.");
                    }

                    $controller = new $controllerClass();
                    if (!method_exists($controller, $actionMethod)) {
                        throw new RuntimeException("Action method [{$actionMethod}] not found on controller [{$controllerClass}].");
                    }

                    call_user_func_array([$controller, $actionMethod], array_merge([$request], $params));
                    return;
                }
            }
        }

        Response::abort(404, "Page not found: " . htmlspecialchars($path, ENT_QUOTES, 'UTF-8'));
    }

    private static function compilePattern(string $path): string
    {
        // Convert {param} to (?P<param>[^/]+)
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private static function runMiddleware(string $middlewareDef, Request $request): void
    {
        $parts = explode(':', $middlewareDef, 2);
        $alias = $parts[0];
        $args = isset($parts[1]) ? explode(',', $parts[1]) : [];

        if (!isset(self::$middlewareAliases[$alias])) {
            throw new RuntimeException("Middleware [{$alias}] is not registered.");
        }

        $class = self::$middlewareAliases[$alias];
        $instance = new $class();
        $instance->handle($request, ...$args);
    }
}

class RouteRegistration
{
    private string $method;
    private string $path;
    private $handler;
    private array $middlewares = [];

    public function __construct(string $method, string $path, $handler)
    {
        $this->method = $method;
        $this->path = $path;
        $this->handler = $handler;
    }

    public function middleware(array|string $middlewares): self
    {
        if (is_string($middlewares)) {
            $middlewares = [$middlewares];
        }
        $this->middlewares = array_merge($this->middlewares, $middlewares);
        return $this;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getHandler()
    {
        return $this->handler;
    }

    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }
}
