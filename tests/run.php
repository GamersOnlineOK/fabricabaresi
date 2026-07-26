<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH . '/app');

use App\Core\Audit;
use App\Core\Database;
use App\Core\Migrator;
use App\Services\DeliveryService;
use App\Services\OrderService;

function test_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "✓ {$message}\n";
}

function lint_php_files(): void
{
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(BASE_PATH, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php' || str_contains($file->getPathname(), DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR)) {
            continue;
        }
        $command = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname());
        exec($command, $output, $status);
        if ($status !== 0) {
            throw new RuntimeException("Error de sintaxis en {$file->getPathname()}");
        }
        $output = [];
    }
    test_assert(true, 'Sintaxis PHP válida');
}

function reset_database(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $pdo->exec('DROP TABLE `' . str_replace('`', '``', (string) $table) . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

lint_php_files();

$database = new Database([
    'host' => getenv('DB_HOST') ?: 'db',
    'port' => (int) (getenv('DB_PORT') ?: 3306),
    'name' => getenv('DB_NAME') ?: 'baresi',
    'user' => getenv('DB_USER') ?: 'baresi',
    'password' => getenv('DB_PASSWORD') ?: 'baresi_local',
]);
$pdo = $database->pdo();
reset_database($pdo);

$migrator = new Migrator($pdo, BASE_PATH . '/database/migrations');
$applied = $migrator->migrate();
test_assert(count($applied) === 3, 'Las tres migraciones se aplican');
test_assert((int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 9, 'Se cargan las nueve mesas');
test_assert((int) $pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn() >= 11, 'Se cargan permisos por capacidad');

$password = password_hash('Administrador123!', PASSWORD_DEFAULT);
$pdo->prepare(
    'INSERT INTO users (name, email, password_hash, active, created_at, updated_at)
     VALUES ("Administrador", "admin@example.test", ?, 1, NOW(), NOW())'
)->execute([$password]);
$userId = (int) $pdo->lastInsertId();
$adminRoleId = (int) $pdo->query('SELECT id FROM roles WHERE code = "ADMIN"')->fetchColumn();
$pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$userId, $adminRoleId]);

$pdo->exec(
    'INSERT INTO clients
     (code, business_name, active, created_at, updated_at)
     VALUES ("CLI-001", "Cliente de prueba", 1, NOW(), NOW())'
);
$clientId = (int) $pdo->lastInsertId();
$categoryId = (int) $pdo->query('SELECT id FROM categories ORDER BY display_order LIMIT 1')->fetchColumn();
$sectorQuery = $pdo->prepare('SELECT id FROM production_sectors WHERE category_id = ?');
$sectorQuery->execute([$categoryId]);
$sectorId = (int) $sectorQuery->fetchColumn();

$pdo->exec(
    'INSERT INTO raw_materials
     (code, name, unit, stock_current, stock_minimum, active, created_at, updated_at)
     VALUES ("HARINA", "Harina", "kg", 100, 10, 1, NOW(), NOW())'
);
$materialId = (int) $pdo->lastInsertId();
$product = $pdo->prepare(
    'INSERT INTO products
     (sku, name, category_id, sector_id, sale_unit, base_price, tracks_stock,
      stock_current, active, created_at, updated_at)
     VALUES ("PROD-001", "Producto de prueba", ?, ?, "UN", 1500, 0, 0, 1, NOW(), NOW())'
);
$product->execute([$categoryId, $sectorId]);
$productId = (int) $pdo->lastInsertId();
$pdo->prepare(
    'INSERT INTO recipes (product_id, version, yield_quantity, active, created_at)
     VALUES (?, 1, 1, 1, NOW())'
)->execute([$productId]);
$recipeId = (int) $pdo->lastInsertId();
$pdo->prepare(
    'INSERT INTO recipe_items (recipe_id, raw_material_id, quantity, waste_percent)
     VALUES (?, ?, 0.5, 0)'
)->execute([$recipeId, $materialId]);

$audit = new Audit($pdo);
$orders = new OrderService($pdo, $audit);
$orderId = $orders->create($clientId, [['product_id' => $productId, 'quantity' => 10]], null, '', $userId);
$orders->confirm($orderId, $userId);
$orders->releaseToProduction($orderId, $userId);

$stock = (float) $pdo->query('SELECT stock_current FROM raw_materials WHERE id = ' . $materialId)->fetchColumn();
test_assert(abs($stock - 95.0) < 0.0001, 'Liberar producción descuenta el consumo de materia prima');
$movement = (float) $pdo->query('SELECT quantity FROM stock_movements ORDER BY id DESC LIMIT 1')->fetchColumn();
test_assert(abs($movement - (-5.0)) < 0.0001, 'El descuento genera un movimiento auditable');
$status = (string) $pdo->query('SELECT status FROM orders WHERE id = ' . $orderId)->fetchColumn();
test_assert($status === 'EN_PRODUCCION', 'El pedido queda en producción');

$productionOrderId = (int) $pdo->query('SELECT id FROM production_orders WHERE order_id = ' . $orderId)->fetchColumn();
$orders->finishProductionOrder($productionOrderId, $userId);
$status = (string) $pdo->query('SELECT status FROM orders WHERE id = ' . $orderId)->fetchColumn();
test_assert($status === 'LISTO', 'Terminar todas las mesas deja el pedido listo');

$itemId = (int) $pdo->query('SELECT id FROM order_items WHERE order_id = ' . $orderId)->fetchColumn();
$deliveries = new DeliveryService($pdo, $audit);
$firstDelivery = $deliveries->create($orderId, [$itemId => 4], null, '', $userId);
$deliveries->dispatch($firstDelivery, 'Camión 1', $userId);
$status = (string) $pdo->query('SELECT status FROM orders WHERE id = ' . $orderId)->fetchColumn();
test_assert($status === 'ENTREGA_PARCIAL', 'Una primera carga deja el pedido en entrega parcial');

$secondDelivery = $deliveries->create($orderId, [$itemId => 6], null, '', $userId);
$deliveries->dispatch($secondDelivery, 'Camión 2', $userId);
$status = (string) $pdo->query('SELECT status FROM orders WHERE id = ' . $orderId)->fetchColumn();
test_assert($status === 'DESPACHADO', 'La última carga despacha el pedido');
test_assert((int) $pdo->query('SELECT COUNT(*) FROM delivery_notes')->fetchColumn() === 2, 'Cada entrega tiene su propio remito');
test_assert((int) $pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn() >= 8, 'Las operaciones críticas quedan auditadas');

echo "\nValidación completa.\n";

