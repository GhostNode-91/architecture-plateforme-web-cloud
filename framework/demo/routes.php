<?php
declare(strict_types=1);

use PortfolioFramework\Application;

return static function (Application $app): void {
    $app->route('GET', '/demo/media', static fn (array $request): array => [
        200,
        [],
        ['items' => [['id' => 1, 'title' => 'Demo clip']]],
    ]);
};
