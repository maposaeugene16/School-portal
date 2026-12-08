<?php
declare(strict_types=1);

header('X-Mavambo-Public-Root: 1');

// Caddy sends non-file requests here. Apache's .htaccess is not used by Vercel.
$path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

if (preg_match('~^/actions/([A-Za-z0-9_-]+\.php)$~D', $path, $matches)) {
    $_GET['file'] = $matches[1];
    require __DIR__ . '/actions/index.php';
    exit;
}

if ($path !== '/' && $path !== '/index.php') {
    http_response_code(404);
    echo 'Not found';
    exit;
}

require dirname(__DIR__) . '/index.php';
