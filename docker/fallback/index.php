<?php
// Lightweight fallback router for pre-Laravel infrastructure healthcheck verification.
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($uri === '/up' || $uri === '/health') {
    header('Content-Type: application/json');
    http_response_code(503);
    echo json_encode([
        'status' => 'not_ready',
        'service' => 'bmp-web',
        'mode' => 'placeholder',
        'timestamp' => gmdate('c'),
    ]);
    exit;
}

header('Content-Type: application/json');
http_response_code(200);
echo json_encode([
    'app' => 'Book Management Platform (BMP)',
    'status' => 'infrastructure-ready',
    'message' => 'Waiting for Laravel 13 + Filament 4 skeleton initialization.',
]);
