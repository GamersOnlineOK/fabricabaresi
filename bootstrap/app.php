<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH . '/app');
require_once BASE_PATH . '/app/Core/functions.php';

$configFile = BASE_PATH . '/config/config.local.php';
if (!is_file($configFile)) {
    throw new RuntimeException('La configuración local no existe.');
}

$config = require $configFile;
date_default_timezone_set($config['app']['timezone'] ?? 'America/Argentina/Buenos_Aires');
\App\Core\Session::start(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

$database = new \App\Core\Database($config['database']);
$pdo = $database->pdo();
$auth = new \App\Core\Auth($pdo);
$audit = new \App\Core\Audit($pdo);

return [
    'name' => $config['app']['name'] ?? 'Sistema Baresi',
    'company_name' => $config['company']['name'] ?? 'Fábrica Baresi',
    'config' => $config,
    'database' => $database,
    'pdo' => $pdo,
    'auth' => $auth,
    'audit' => $audit,
    'orders' => new \App\Services\OrderService($pdo, $audit),
    'deliveries' => new \App\Services\DeliveryService($pdo, $audit),
];

