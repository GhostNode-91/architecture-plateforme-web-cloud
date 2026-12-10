<?php
declare(strict_types=1);

namespace PortfolioFramework;

use Closure;

final class Application
{
    private array $routes = [];
    private array $middleware = [];

    public function route(string $method, string $path, Closure $handler): void
    {
        $this->routes[$path][strtoupper($method)] = $handler;
    }

    public function use(Closure $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function handle(array $request): array
    {
        $dispatch = function (array $request): array {
            $path = $request['path'];
            $method = $request['method'];
            $handlers = $this->routes[$path] ?? [];
            if ($handlers === []) {
                return [404, [], ['error' => 'Route not found']];
            }
            if (!isset($handlers[$method])) {
                return [405, ['Allow' => implode(', ', array_keys($handlers))], ['error' => 'Method not allowed']];
            }

            return $handlers[$method]($request);
        };

        foreach (array_reverse($this->middleware) as $middleware) {
            $next = $dispatch;
            $dispatch = static fn (array $request): array => $middleware($request, $next);
        }

        return $dispatch($request);
    }

    public function run(): void
    {
        try {
            [$status, $headers, $payload] = $this->handle([
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                'path' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
                'query' => $_GET,
            ]);
            $body = json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (\Throwable $error) {
            error_log((string) $error);
            $status = 500;
            $headers = [];
            $body = '{"error":"Internal server error"}';
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $body;
    }
}
