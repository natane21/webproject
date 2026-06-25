<?php
// ============================================================
//  Front Controller  —  restaurant-backend/api/index.php
//  Base URL:  http://localhost/restaurant-backend/api/
// ============================================================

require_once __DIR__ . '/../helpers/functions.php';

setHeaders();

// Parse the URI path after /api/
$requestUri  = $_SERVER['REQUEST_URI'];
$scriptDir   = dirname($_SERVER['SCRIPT_NAME']); // /restaurant-backend/api
$path        = parse_url($requestUri, PHP_URL_PATH);
$path        = str_replace($scriptDir, '', $path);
$path        = trim($path, '/');
$segments    = array_values(array_filter(explode('/', $path)));

$resource = $segments[0] ?? '';
$subPath  = implode('/', array_slice($segments, 1));  // everything after resource

// ─── Route table ─────────────────────────────────────────
$routes = [
    'auth'          => __DIR__ . '/auth/index.php',
    'menu'          => __DIR__ . '/menu/index.php',
    'categories'    => __DIR__ . '/categories/index.php',
    'reservations'  => __DIR__ . '/reservations/index.php',
    'orders'        => __DIR__ . '/orders/index.php',
    'contact'       => __DIR__ . '/contact/index.php',
    'gallery'       => __DIR__ . '/gallery/index.php',
    'testimonials'  => __DIR__ . '/testimonials/index.php',
    'blog'          => __DIR__ . '/blog/index.php',
    'newsletter'    => __DIR__ . '/newsletter/index.php',
    'chefs'         => __DIR__ . '/chefs/index.php',
    'upload'        => __DIR__ . '/upload/index.php',
];

if (array_key_exists($resource, $routes)) {
    // Expose sub-path to sub-controllers
    define('SUB_PATH', $subPath);
    define('SEGMENTS', $segments);
    require $routes[$resource];
} else {
    error('Endpoint not found.', 404);
}
