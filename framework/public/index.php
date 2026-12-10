<?php
declare(strict_types=1);

use PortfolioFramework\Application;

require dirname(__DIR__) . '/src/Application.php';

$app = new Application();
$app->use(static function (array $request, Closure $next): array {
    [$status, $headers, $payload] = $next($request);
    $headers['X-Content-Type-Options'] = 'nosniff';
    return [$status, $headers, $payload];
});
$app->route('GET', '/health', static fn (array $request): array => [200, [], ['status' => 'ok']]);

$registerDemoRoutes = require dirname(__DIR__) . '/demo/routes.php';
$registerDemoRoutes($app);
$app->run();
