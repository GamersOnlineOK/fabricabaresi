<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH . '/app');

$configFile = BASE_PATH . '/config/config.local.php';
if (!is_file($configFile)) {
    throw new RuntimeException('La configuración local no existe.');
}

$config = require $configFile;
date_default_timezone_set($config['app']['timezone'] ?? 'America/Argentina/Buenos_Aires');

$database = new \App\Core\Database($config['database']);

return [
    'name' => $config['app']['name'] ?? 'Sistema Baresi',
    'company_name' => $config['company']['name'] ?? 'Fábrica Baresi',
    'config' => $config,
    'database' => $database,
];

