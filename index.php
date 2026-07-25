<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!is_file(BASE_PATH . '/storage/installed.lock')) {
    header('Location: install/');
    exit;
}

$app = require BASE_PATH . '/bootstrap/app.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($app['name'], ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f3f1e9; color: #16231c; }
        main { width: min(680px, calc(100% - 40px)); background: white; padding: 42px; border-radius: 22px; box-shadow: 0 20px 60px #193c2c18; }
        span { color: #1d6849; font-size: 12px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        h1 { margin: 12px 0; font-family: Georgia, serif; font-size: clamp(34px, 7vw, 56px); }
        p { color: #637169; line-height: 1.6; }
    </style>
</head>
<body>
<main>
    <span>Instalación completada</span>
    <h1><?= htmlspecialchars($app['company_name'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p>La base instalable está funcionando. El siguiente módulo incorporará el inicio de sesión y la administración.</p>
</main>
</body>
</html>

