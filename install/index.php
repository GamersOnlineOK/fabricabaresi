<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

if (is_file(BASE_PATH . '/storage/installed.lock')) {
    header('Location: ../');
    exit;
}

require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH . '/app');

date_default_timezone_set('America/Argentina/Buenos_Aires');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$requirements = [
    'PHP 8.3 o superior' => version_compare(PHP_VERSION, '8.3.0', '>='),
    'Extensión PDO' => extension_loaded('pdo'),
    'Extensión PDO MySQL' => extension_loaded('pdo_mysql'),
    'Extensión mbstring' => extension_loaded('mbstring'),
    'Extensión OpenSSL' => extension_loaded('openssl'),
    'Extensión JSON' => extension_loaded('json'),
    'Carpeta config escribible' => is_writable(BASE_PATH . '/config'),
    'Carpeta storage escribible' => is_writable(BASE_PATH . '/storage'),
];
$requirementsOk = !in_array(false, $requirements, true);
$errors = [];
$success = false;

if (empty($_SESSION['installer_csrf'])) {
    $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['installer_csrf'], $token)) {
        $errors[] = 'La sesión del instalador venció. Recargá la página.';
    } elseif (!$requirementsOk) {
        $errors[] = 'El servidor todavía no cumple todos los requisitos.';
    } else {
        $input = [
            'db_host' => trim((string) ($_POST['db_host'] ?? 'localhost')),
            'db_port' => (int) ($_POST['db_port'] ?? 3306),
            'db_name' => trim((string) ($_POST['db_name'] ?? '')),
            'db_user' => trim((string) ($_POST['db_user'] ?? '')),
            'db_password' => (string) ($_POST['db_password'] ?? ''),
            'company_name' => trim((string) ($_POST['company_name'] ?? '')),
            'company_tax_id' => trim((string) ($_POST['company_tax_id'] ?? '')),
            'admin_name' => trim((string) ($_POST['admin_name'] ?? '')),
            'admin_email' => mb_strtolower(trim((string) ($_POST['admin_email'] ?? ''))),
            'admin_password' => (string) ($_POST['admin_password'] ?? ''),
        ];

        if (
            !preg_match('/^[a-zA-Z0-9._:-]+$/', $input['db_host'])
            || $input['db_port'] < 1
            || $input['db_port'] > 65535
        ) {
            $errors[] = 'El servidor o el puerto de MySQL no son válidos.';
        }
        if (
            !preg_match('/^[a-zA-Z0-9_]+$/', $input['db_name'])
            || $input['db_user'] === ''
        ) {
            $errors[] = 'Completá la base y el usuario de MySQL.';
        }
        if ($input['company_name'] === '') {
            $errors[] = 'Completá el nombre de la empresa.';
        }
        if ($input['admin_name'] === '' || !filter_var($input['admin_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Completá el administrador y un correo válido.';
        }
        if (strlen($input['admin_password']) < 12) {
            $errors[] = 'La contraseña debe tener al menos 12 caracteres.';
        }

        if (!$errors) {
            try {
                $database = new \App\Core\Database([
                    'host' => $input['db_host'],
                    'port' => $input['db_port'],
                    'name' => $input['db_name'],
                    'user' => $input['db_user'],
                    'password' => $input['db_password'],
                ]);
                $pdo = $database->pdo();

                $migrator = new \App\Core\Migrator(
                    $pdo,
                    BASE_PATH . '/database/migrations'
                );
                $migrator->migrate();

                $pdo->beginTransaction();
                try {
                    $role = $pdo->prepare(
                        'INSERT INTO roles (name, code, description, created_at)
                         VALUES (?, ?, ?, NOW())
                         ON DUPLICATE KEY UPDATE
                         id = LAST_INSERT_ID(id),
                         name = VALUES(name),
                         description = VALUES(description)'
                    );
                    $role->execute(['Administrador', 'ADMIN', 'Acceso total al sistema']);
                    $roleId = (int) $pdo->lastInsertId();

                    $user = $pdo->prepare(
                        'INSERT INTO users
                         (name, email, password_hash, active, created_at, updated_at)
                         VALUES (?, ?, ?, 1, NOW(), NOW())
                         ON DUPLICATE KEY UPDATE
                         id = LAST_INSERT_ID(id),
                         name = VALUES(name),
                         password_hash = VALUES(password_hash),
                         active = 1,
                         updated_at = NOW()'
                    );
                    $user->execute([
                        $input['admin_name'],
                        $input['admin_email'],
                        password_hash($input['admin_password'], PASSWORD_DEFAULT),
                    ]);
                    $userId = (int) $pdo->lastInsertId();

                    $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)')
                        ->execute([$userId, $roleId]);

                    $setting = $pdo->prepare(
                        'INSERT INTO settings (setting_key, setting_value, updated_at)
                         VALUES (?, ?, NOW())
                         ON DUPLICATE KEY UPDATE
                         setting_value = VALUES(setting_value),
                         updated_at = NOW()'
                    );
                    $setting->execute(['company.name', $input['company_name']]);
                    $setting->execute(['company.tax_id', $input['company_tax_id']]);
                    $setting->execute(['app.version', '0.1.0']);
                    $pdo->commit();
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $exception;
                }

                $config = [
                    'app' => [
                        'name' => 'Sistema Baresi',
                        'timezone' => 'America/Argentina/Buenos_Aires',
                        'debug' => false,
                    ],
                    'company' => [
                        'name' => $input['company_name'],
                        'tax_id' => $input['company_tax_id'],
                    ],
                    'database' => [
                        'host' => $input['db_host'],
                        'port' => $input['db_port'],
                        'name' => $input['db_name'],
                        'user' => $input['db_user'],
                        'password' => $input['db_password'],
                    ],
                ];

                $configPhp = "<?php\nreturn " . var_export($config, true) . ";\n";
                installer_write_atomic(BASE_PATH . '/config/config.local.php', $configPhp);
                @chmod(BASE_PATH . '/config/config.local.php', 0640);

                $lock = json_encode([
                    'version' => '0.1.0',
                    'installed_at' => date(DATE_ATOM),
                ], JSON_PRETTY_PRINT);
                installer_write_atomic(BASE_PATH . '/storage/installed.lock', (string) $lock);

                unset($_SESSION['installer_csrf']);
                $success = true;
            } catch (Throwable $exception) {
                error_log('Installer: ' . $exception->getMessage());
                $errors[] = 'No se pudo completar la instalación. Revisá la conexión y que la base esté vacía.';
            }
        }
    }
}

function installer_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function installer_write_atomic(string $path, string $contents): void
{
    $temporary = $path . '.tmp-' . bin2hex(random_bytes(6));
    if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo escribir un archivo requerido.');
    }
    if (!rename($temporary, $path)) {
        @unlink($temporary);
        throw new RuntimeException('No se pudo finalizar la escritura de un archivo requerido.');
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalar Sistema Baresi</title>
    <link rel="stylesheet" href="install.css">
</head>
<body>
<main class="installer">
    <aside>
        <span class="brand">Fábrica Baresi</span>
        <h1>Instalación del sistema</h1>
        <p>Configurá la base, la empresa y el primer administrador.</p>
        <ol>
            <li class="active">Requisitos</li>
            <li class="active">Base de datos</li>
            <li class="active">Administrador</li>
            <li>Finalización</li>
        </ol>
    </aside>
    <section class="content">
        <?php if ($success): ?>
            <div class="success-mark">✓</div>
            <h2>Instalación completada</h2>
            <p>El instalador quedó bloqueado y el sistema está listo para continuar.</p>
            <a class="button" href="../">Abrir el sistema</a>
        <?php else: ?>
            <div class="heading">
                <div><span>Paso inicial</span><h2>Preparar instalación</h2></div>
                <small>PHP <?= installer_h(PHP_VERSION) ?></small>
            </div>

            <?php foreach ($errors as $error): ?>
                <div class="alert"><?= installer_h($error) ?></div>
            <?php endforeach; ?>

            <div class="requirements">
                <?php foreach ($requirements as $label => $passed): ?>
                    <div><span><?= $passed ? '✓' : '×' ?></span><?= installer_h($label) ?></div>
                <?php endforeach; ?>
            </div>

            <?php if ($requirementsOk): ?>
                <form method="post" autocomplete="off">
                    <input type="hidden" name="csrf" value="<?= installer_h($_SESSION['installer_csrf']) ?>">

                    <fieldset>
                        <legend>Base de datos</legend>
                        <div class="grid">
                            <label>Servidor<input name="db_host" value="localhost" required></label>
                            <label>Puerto<input name="db_port" type="number" value="3306" min="1" max="65535" required></label>
                        </div>
                        <label>Nombre de la base<input name="db_name" required></label>
                        <label>Usuario MySQL<input name="db_user" required></label>
                        <label>Contraseña MySQL<input name="db_password" type="password"></label>
                    </fieldset>

                    <fieldset>
                        <legend>Empresa</legend>
                        <label>Nombre<input name="company_name" value="Fábrica Baresi" required></label>
                        <label>CUIT<input name="company_tax_id"></label>
                    </fieldset>

                    <fieldset>
                        <legend>Administrador</legend>
                        <label>Nombre completo<input name="admin_name" required></label>
                        <label>Correo<input name="admin_email" type="email" required></label>
                        <label>Contraseña<input name="admin_password" type="password" minlength="12" required></label>
                        <p class="hint">Mínimo 12 caracteres.</p>
                    </fieldset>

                    <button type="submit">Instalar sistema</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
