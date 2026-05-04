<?php

namespace Jostar\Php;

class Route
{
    private static array $routes = [];
    private static array $groupOptions = [];
    private static array $patterns = [];

    public static function match(array $methods, string $uri, callable|array $action): static
    {
        $instance = null;

        foreach ($methods as $method) {
            // Intern dieselbe Logik wie addRoute()
            $prefix = self::$groupOptions['prefix'] ?? '';
            $middlewares = self::$groupOptions['middleware'] ?? [];

            $fullUri = '/' . trim(($prefix ? $prefix . '/' : '') . trim($uri, '/'), '/');
            $fullUri = preg_replace('#//+#', '/', $fullUri);

            self::$routes[] = [
                'method' => strtoupper($method),
                'uri' => $fullUri,
                'action' => $action,
                'middleware' => $middlewares,
                'name' => null,
            ];

            // für ->name() Rückgabe nur einmal speichern
            $instance ??= new static;
        }

        return $instance;
    }
    
    // ---------------- Grundrouten ----------------
    public static function get(string $uri, callable|array $action): static
    {
        return self::addRoute('GET', $uri, $action);
    }

    public static function post(string $uri, callable|array $action): static
    {
        return self::addRoute('POST', $uri, $action);
    }

    public static function delete(string $uri, callable|array $action): static
    {
        return self::addRoute('DELETE', $uri, $action);
    }

    public static function redirect(string $from, string $to, int $status = 302): void
    {
        self::$routes[] = [
            'method' => 'GET',
            'uri' => $from,
            'action' => fn() => redirect($to, $status),
            'middleware' => [],
            'name' => null,
        ];
    }

    // ---------------- Gruppierungen ----------------
    public static function prefix(string $prefix, callable $callback): void
    {
        $prev = self::$groupOptions['prefix'] ?? '';
        self::$groupOptions['prefix'] = trim($prev . '/' . trim($prefix, '/'), '/');
        $callback();
        self::$groupOptions['prefix'] = $prev;
    }

    public static function middleware(array|string $middlewares, callable $callback): void
    {
        $prev = self::$groupOptions['middleware'] ?? [];
        self::$groupOptions['middleware'] = array_merge($prev, (array)$middlewares);
        $callback();
        self::$groupOptions['middleware'] = $prev;
    }

    // ---------------- Named Routes ----------------
    public function name(string $name): static
    {
        $index = array_key_last(self::$routes);
        self::$routes[$index]['name'] = $name;
        return $this;
    }

    // ---------------- Benutzerdefinierte Typen ----------------
    public static function pattern(string $name, string $regex): void
    {
        self::$patterns[$name] = $regex;
    }

    public static function getPatterns(): array
    {
        return self::$patterns;
    }

    // ---------------- Interne Methoden ----------------
    private static function addRoute(string $method, string $uri, callable|array $action): static
    {
        $prefix = self::$groupOptions['prefix'] ?? '';
        $middlewares = self::$groupOptions['middleware'] ?? [];
        $uri = '/' . trim(($prefix ? $prefix . '/' : '') . trim($uri, '/'), '/');

        self::$routes[] = [
            'method' => strtoupper($method),
            'uri' => $uri,
            'action' => $action,
            'middleware' => $middlewares,
            'name' => null,
        ];

        return new static;
    }

    public static function getRoutes(): array
    {
        return self::$routes;
    }

    // ---------------- URL Generator ----------------
    public static function url(string $name, array $params = []): ?string
    {
        foreach (self::$routes as $route) {
            if ($route['name'] === $name) {
                $url = $route['uri'];
                foreach ($params as $key => $value) {
                    $url = preg_replace('/\{' . $key . '(?::[a-zA-Z0-9_]+)?\??\}/', $value, $url);
                }
                // Entferne nicht gesetzte optionale Segmente
                $url = preg_replace('#\{[a-zA-Z0-9_]+(?::[a-zA-Z0-9_]+)?\?\}#', '', $url);
                return rtrim($url, '/') ?: '/';
            }
        }
        return null;
    }
}