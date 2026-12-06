<?php

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

/*
 * Vercel runs this as a serverless function whose filesystem is read-only except /tmp.
 * Laravel writes compiled views, framework caches and logs, so point those at /tmp, and keep
 * sessions and cache in the database so they survive between function instances.
 * Values already set in the Vercel project settings win over these defaults.
 */
$defaults = [
    'VIEW_COMPILED_PATH' => '/tmp/views',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'LOG_CHANNEL' => 'stderr',
    'SESSION_DRIVER' => 'database',
    'CACHE_STORE' => 'database',
];

foreach ($defaults as $key => $value) {
    if (getenv($key) === false && !isset($_ENV[$key]) && !isset($_SERVER[$key])) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}

if (!is_dir('/tmp/views')) {
    @mkdir('/tmp/views', 0755, true);
}

require __DIR__.'/../public/index.php';
