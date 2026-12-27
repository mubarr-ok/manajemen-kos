<?php

// Vercel mounts the application read-only. Laravel needs these paths before
// package discovery and provider registration, even on the first request.
$runtime = sys_get_temp_dir().'/koskita';
foreach (['bootstrap', 'framework/views', 'framework/sessions', 'framework/cache/data', 'logs'] as $directory) {
    $path = $runtime.'/'.$directory;
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException("Cannot create Laravel runtime directory: {$path}");
    }
}

$_ENV['LARAVEL_STORAGE_PATH'] = $_SERVER['LARAVEL_STORAGE_PATH'] = $runtime;
$_SERVER['APP_PACKAGES_CACHE'] = $runtime.'/bootstrap/packages.php';
$_SERVER['APP_SERVICES_CACHE'] = $runtime.'/bootstrap/services.php';
$_SERVER['APP_CONFIG_CACHE'] = $runtime.'/bootstrap/config.php';
$_SERVER['APP_ROUTES_CACHE'] = $runtime.'/bootstrap/routes.php';
$_SERVER['APP_EVENTS_CACHE'] = $runtime.'/bootstrap/events.php';
$_SERVER['VIEW_COMPILED_PATH'] = $runtime.'/framework/views';

// Keep explicitly configured Vercel drivers, including shared session stores.
foreach ([
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'LOG_CHANNEL' => 'stderr',
    'SESSION_DRIVER' => 'cookie',
    'SESSION_SECURE_COOKIE' => 'true',
] as $key => $value) {
    if (!isset($_SERVER[$key]) && !isset($_ENV[$key]) && getenv($key) === false) {
        $_SERVER[$key] = $value;
    }
}

require __DIR__.'/../public/index.php';
