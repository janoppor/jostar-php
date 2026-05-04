<?php

namespace Jostar\Php;

use ReflectionMethod;
use ReflectionFunction;
use Closure;
use ReflectionFunctionAbstract;
use Exception;

class Router
{
    private static array $typePatterns = [
        'number' => '[0-9]+',
        'alpha'  => '[a-zA-Z]+',
        'alnum'  => '[a-zA-Z0-9]+',
        'uuid'   => '[0-9a-fA-F\-]+',
        'any'    => '[^/]+',
    ];

    public static function dispatch(): Response
    {
        $request = new Request();
        self::$typePatterns = array_merge(self::$typePatterns, Route::getPatterns());

        foreach (Route::getRoutes() as $route) {
            if ($request->method !== $route['method']) continue;

            $pattern = self::buildPattern($route['uri']);
            if (preg_match("#^{$pattern}$#", $request->uri, $matches)) {
                array_shift($matches);

                // Platzhalter-Namen extrahieren
                preg_match_all('/\{([a-zA-Z0-9_]+)(?::[a-zA-Z0-9_]+)?\??\}/', $route['uri'], $paramNames);
                $paramNames = $paramNames[1] ?? [];

                // Route-Parameter als key => value
                $request->routeParams = array_combine(
                    $paramNames,
                    $matches + array_fill(0, count($paramNames), null)
                );

                $action = self::resolveAction($route['action'], $request);

                // Middleware-Kette
                foreach (array_reverse($route['middleware']) as $middlewareClass) {
                    $middleware = new $middlewareClass();
                    $next = $action;
                    $action = fn($req) => $middleware->handle($req, $next);
                }

                return $action($request);
            }
        }

        http_response_code(404);
        echo "404 Not Found";
        exit();
    }

    private static function buildPattern(string $uri): string
    {
        // Optionalen Slash zusammen mit Parameter erfassen
        return preg_replace_callback('#(/?)\{([a-zA-Z0-9_]+)(?::([a-zA-Z0-9_]+))?(\?)?\}#', function($m) {
            $optional = !empty($m[4]);
            $type = $m[3] ?? 'any';
            $regex = self::$typePatterns[$type] ?? self::$typePatterns['any'];

            if ($optional) {
                return '(?:/(' . $regex . '))?';
            } else {
                return '/' . '(' . $regex . ')';
            }
        }, $uri);
    }

    private static function resolveAction(callable|array $action, Request $request): callable
    {
        if (is_array($action)) {
            [$class, $method] = $action;
            $controller = new $class();
            return function($req) use ($controller, $method) {
                $ref = new ReflectionMethod($controller, $method);
                $args = self::mapParameters($ref, $req->routeParams, $req);
                return $ref->invokeArgs($controller, $args);
            };
        }

        if (is_callable($action)) {
            $ref = new ReflectionFunction(Closure::fromCallable($action));
            return function($req) use ($action, $ref) {
                $args = self::mapParameters($ref, $req->routeParams, $req);
                return $ref->invokeArgs($args);
            };
        }

        throw new Exception("Invalid route action type.");
    }

    private static function mapParameters(ReflectionFunctionAbstract $ref, array $routeParams, Request $request): array
    {
        $args = [];

        foreach ($ref->getParameters() as $param) {
            $name = $param->getName();
            $type = $param->getType()?->getName() ?? 'string';

            if ($type === Request::class) {
                $args[] = $request;
            } else {
                // Named Matching: Paramname wird in routeParams gesucht
                $value = $routeParams[$name] ?? $param->getDefaultValue() ?? null;
                if ($value !== null && in_array($type, ['int','float','bool','string'])) {
                    settype($value, $type);
                }
                $args[] = $value;
            }
        }

        return $args;
    }
}

// ======================================================
// Beispielcontroller & Middleware
// ======================================================

/*
class ContainerController
{
    public function run(Request $r, int $id = 0)
    {
        return "Running container with ID: {$id}";
    }

    public function info(string $slug = 'default')
    {
        return "Info for slug: {$slug}";
    }
}

class AuthMiddleware
{
    public function handle(Request $r, $next)
    {
        if (($r->get['token'] ?? null) !== 'secret') {
            http_response_code(401);
            return "Unauthorized (missing token)";
        }
        return $next($r);
    }
}

// ======================================================
// Benutzerdefinierte Muster
// ======================================================
Route::pattern('hex', '[A-Fa-f0-9]+');

// ======================================================
// Beispielrouten
// ======================================================

// 1️⃣ Closure + optionaler Parameter
Route::get('/api/hello/{name:alpha?}', fn($name = 'World') => "Hello, $name!")
    ->name('hello');

// 2️⃣ Controller-Aufruf
Route::get('/api/run/{id:number?}', [ContainerController::class, 'run'])
    ->name('container.run');

// 3️⃣ Controller mit Standardwert
Route::get('/api/info/{slug:alnum?}', [ContainerController::class, 'info'])
    ->name('container.info');

// 4️⃣ Middleware + Prefix
Route::middleware([AuthMiddleware::class], function() {
    Route::prefix('admin', function() {
        Route::get('/check/{hex:hex?}', fn($hex = 'none') => "Admin check: $hex")
            ->name('admin.check');
    });
});

// 5️⃣ Redirect
Route::redirect('/old', '/api/hello');

// ======================================================
// URL-Generierungstest
// ======================================================
echo "<pre>";
echo "Generated URLs:\n";
echo "- " . Route::url('hello', ['name' => 'Alice']) . "\n";
echo "- " . Route::url('container.run', ['id' => 42]) . "\n";
echo "- " . Route::url('admin.check', ['hex' => 'FFEE99']) . "\n";
echo "</pre><hr>";

// ======================================================
// Dispatcher starten
// ======================================================
Router::dispatch();
*/