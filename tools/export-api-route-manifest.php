#!/usr/bin/env php
<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Route;

$root = dirname(__DIR__);
$autoload = $root.'/vendor/autoload.php';

if (! is_file($autoload)) {
    fwrite(STDERR, "Composer dependencies are missing. Run composer install first.\n");
    exit(1);
}

require $autoload;

$app = require $root.'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

$included = static function (string $uri, ?string $name): bool {
    return str_starts_with($uri, 'api/')
        || str_starts_with($uri, 'merchant-api/')
        || str_starts_with($uri, 'agent-api/')
        || str_starts_with($uri, 'pay/')
        || str_starts_with($uri, 'global/')
        || $uri === 'flutterwave/withdraw_webhooks'
        || str_starts_with($uri, 'payment-link/gateway/payment/')
        || str_starts_with($name ?? '', 'admin.sanctum.');
};

$surfaceFor = static function (string $uri, ?string $name): string {
    if (str_starts_with($name ?? '', 'admin.sanctum.')) {
        return 'admin_session';
    }

    if (str_starts_with($uri, 'api/sanctum/v1/')) {
        return 'public_sanctum_scan';
    }

    if (str_starts_with($uri, 'merchant-api/')) {
        return 'merchant_application';
    }

    if (str_starts_with($uri, 'agent-api/')) {
        return 'agent_application';
    }

    if (str_starts_with($uri, 'api/user/')) {
        return 'user_application';
    }

    if (str_starts_with($uri, 'api/')) {
        return 'shared_api';
    }

    if (str_starts_with($uri, 'pay/')) {
        return 'qrpay_developer_or_checkout';
    }

    if (str_starts_with($uri, 'global/') || $uri === 'flutterwave/withdraw_webhooks') {
        return 'global_or_provider_callback';
    }

    if (str_starts_with($uri, 'payment-link/gateway/payment/')) {
        return 'browser_payment_return';
    }

    return 'other';
};

$manifestRoutes = [];

foreach (Route::getRoutes() as $route) {
    $uri = $route->uri();
    $name = $route->getName();

    if (! $included($uri, $name)) {
        continue;
    }

    $methods = array_values(array_unique($route->methods()));
    $middleware = array_values(array_unique(array_map(
        static fn ($item): string => (string) $item,
        $route->middleware()
    )));

    sort($methods);
    sort($middleware);

    $manifestRoutes[] = [
        'surface' => $surfaceFor($uri, $name),
        'methods' => $methods,
        'uri' => $uri,
        'name' => $name,
        'action' => $route->getActionName(),
        'middleware' => $middleware,
    ];
}

usort($manifestRoutes, static function (array $left, array $right): int {
    return [
        $left['surface'],
        $left['uri'],
        implode(',', $left['methods']),
        $left['name'] ?? '',
    ] <=> [
        $right['surface'],
        $right['uri'],
        implode(',', $right['methods']),
        $right['name'] ?? '',
    ];
});

$json = json_encode([
    'schema_version' => 1,
    'generated_by' => 'tools/export-api-route-manifest.php',
    'routes' => $manifestRoutes,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;

$options = [
    'output' => null,
    'check' => null,
];

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--output=')) {
        $options['output'] = substr($argument, strlen('--output='));
    } elseif (str_starts_with($argument, '--check=')) {
        $options['check'] = substr($argument, strlen('--check='));
    } else {
        fwrite(STDERR, "Usage: php tools/export-api-route-manifest.php [--output=PATH | --check=PATH]\n");
        exit(2);
    }
}

if ($options['output'] !== null && $options['check'] !== null) {
    fwrite(STDERR, "Choose either --output or --check, not both.\n");
    exit(2);
}

$resolvePath = static function (string $path) use ($root): string {
    return str_starts_with($path, DIRECTORY_SEPARATOR)
        ? $path
        : $root.DIRECTORY_SEPARATOR.$path;
};

if ($options['check'] !== null) {
    $path = $resolvePath($options['check']);

    if (! is_file($path)) {
        fwrite(STDERR, "Manifest baseline does not exist: {$path}\n");
        exit(2);
    }

    $expected = file_get_contents($path);

    if ($expected === false || $expected !== $json) {
        fwrite(STDERR, "API route manifest differs from {$path}. Regenerate and review the contract changes.\n");
        exit(1);
    }

    fwrite(STDOUT, "API route manifest matches {$path} (".count($manifestRoutes)." routes).\n");
    exit(0);
}

if ($options['output'] !== null) {
    $path = $resolvePath($options['output']);
    $directory = dirname($path);

    if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
        fwrite(STDERR, "Unable to create output directory: {$directory}\n");
        exit(1);
    }

    if (file_put_contents($path, $json) === false) {
        fwrite(STDERR, "Unable to write API route manifest: {$path}\n");
        exit(1);
    }

    fwrite(STDOUT, "Exported ".count($manifestRoutes)." API routes to {$path}.\n");
    exit(0);
}

fwrite(STDOUT, $json);
