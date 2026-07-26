<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!is_file(BASE_PATH . '/storage/installed.lock')) {
    header('Location: install/');
    exit;
}

$app = require BASE_PATH . '/bootstrap/app.php';

header('Content-Type: text/html; charset=utf-8');

(new \App\Http\Application($app))->handle();

