<?php
$pageTitle = $pageTitle ?? 'Sistema Baresi';
$isLogin = basename($file) === 'login.php';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> · <?= h($app['name']) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="<?= $isLogin ? 'login-page' : '' ?>">
<?php if (!$isLogin): ?>
    <aside class="sidebar">
        <a class="logo" href="<?= route_url('dashboard') ?>"><small>Fábrica</small>Baresi</a>
        <nav>
            <?php
            $navigation = [
                'dashboard.view' => ['dashboard', 'Resumen'],
                'orders.manage' => ['orders', 'Pedidos'],
                'production.manage' => ['production', 'Producción'],
                'deliveries.manage' => ['deliveries', 'Entregas'],
                'clients.manage' => ['clients', 'Clientes'],
                'catalog.manage' => ['categories', 'Categorías / mesas'],
                'catalog.manage#products' => ['products', 'Productos'],
                'materials.manage' => ['materials', 'Materias primas'],
                'catalog.manage#recipes' => ['recipes', 'Recetas'],
                'reports.view' => ['reports', 'Informes'],
                'audit.view' => ['audit', 'Auditoría'],
                'users.manage' => ['users', 'Usuarios'],
            ];
            foreach ($navigation as $permissionKey => [$navRoute, $label]):
                $permission = explode('#', $permissionKey)[0];
                if (!$auth->can($permission)) continue;
            ?>
                <a href="<?= route_url($navRoute) ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="user-card">
            <strong><?= h($user['name'] ?? '') ?></strong>
            <span><?= h($user['email'] ?? '') ?></span>
            <form method="post" action="<?= route_url('logout') ?>">
                <?= csrf_field() ?>
                <button class="link-button">Cerrar sesión</button>
            </form>
        </div>
    </aside>
<?php endif; ?>
<main class="<?= $isLogin ? 'login-shell' : 'workspace' ?>">
    <?php foreach ($flash as $message): ?>
        <div class="flash <?= h($message['type']) ?>"><?= h($message['message']) ?></div>
    <?php endforeach; ?>
    <?php require $file; ?>
</main>
</body>
</html>

