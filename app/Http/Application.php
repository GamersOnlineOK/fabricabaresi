<?php
declare(strict_types=1);

namespace App\Http;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
use PDO;
use RuntimeException;
use Throwable;

final class Application
{
    private readonly PDO $pdo;
    private readonly Auth $auth;

    public function __construct(private readonly array $app)
    {
        $this->pdo = $app['pdo'];
        $this->auth = $app['auth'];
    }

    public function handle(): void
    {
        $route = trim((string) ($_GET['route'] ?? 'dashboard'), '/');

        if ($route === 'login') {
            $this->login();
            return;
        }

        if (!$this->auth->check()) {
            redirect_to('login');
        }

        if ($route === 'logout') {
            $this->requirePost();
            Csrf::validate($_POST['csrf'] ?? null);
            $this->auth->logout();
            redirect_to('login');
        }

        $permissions = [
            'dashboard' => 'dashboard.view',
            'clients' => 'clients.manage',
            'categories' => 'catalog.manage',
            'products' => 'catalog.manage',
            'materials' => 'materials.manage',
            'recipes' => 'catalog.manage',
            'orders' => 'orders.manage',
            'production' => 'production.manage',
            'deliveries' => 'deliveries.manage',
            'reports' => 'reports.view',
            'audit' => 'audit.view',
            'users' => 'users.manage',
        ];
        if (!isset($permissions[$route])) {
            http_response_code(404);
            View::render('error', $this->data(['message' => 'La página solicitada no existe.']));
            return;
        }
        if (!$this->auth->can($permissions[$route])) {
            http_response_code(403);
            View::render('error', $this->data(['message' => 'No tenés permiso para acceder a esta sección.']));
            return;
        }

        try {
            match ($route) {
                'dashboard' => $this->dashboard(),
                'clients' => $this->clients(),
                'categories' => $this->categories(),
                'products' => $this->products(),
                'materials' => $this->materials(),
                'recipes' => $this->recipes(),
                'orders' => $this->orders(),
                'production' => $this->production(),
                'deliveries' => $this->deliveries(),
                'reports' => $this->reports(),
                'audit' => $this->audit(),
                'users' => $this->users(),
                default => null,
            };
        } catch (Throwable $exception) {
            error_log('Application: ' . $exception->getMessage());
            Session::flash('error', $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'No se pudo completar la operación.');
            redirect_to($route);
        }
    }

    private function login(): void
    {
        if ($this->auth->check()) {
            redirect_to('dashboard');
        }
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                Csrf::validate($_POST['csrf'] ?? null);
                if ($this->auth->attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''))) {
                    redirect_to('dashboard');
                }
                $error = 'El correo o la contraseña no son correctos.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
        View::render('login', $this->data(['error' => $error]));
    }

    private function dashboard(): void
    {
        $metrics = [
            'Pedidos recibidos' => $this->scalar('SELECT COUNT(*) FROM orders WHERE status IN ("RECIBIDO", "CONFIRMADO")'),
            'En producción' => $this->scalar('SELECT COUNT(*) FROM orders WHERE status = "EN_PRODUCCION"'),
            'Listos para entrega' => $this->scalar('SELECT COUNT(*) FROM orders WHERE status IN ("LISTO", "ENTREGA_PARCIAL")'),
            'Stock bajo' => $this->scalar('SELECT COUNT(*) FROM raw_materials WHERE active = 1 AND stock_current <= stock_minimum'),
        ];
        $recent = $this->pdo->query(
            'SELECT o.id, o.code, o.status, o.order_date, o.total, c.business_name
             FROM orders o JOIN clients c ON c.id = o.client_id
             ORDER BY o.id DESC LIMIT 8'
        )->fetchAll();
        View::render('dashboard', $this->data(compact('metrics', 'recent')));
    }

    private function clients(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $code = trim((string) ($_POST['code'] ?? ''));
            $name = trim((string) ($_POST['business_name'] ?? ''));
            if ($code === '' || $name === '') {
                throw new RuntimeException('Código y razón social son obligatorios.');
            }
            $query = $this->pdo->prepare(
                'INSERT INTO clients
                 (code, business_name, trade_name, email, phone, address, locality, payment_terms,
                  active, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())'
            );
            $query->execute([
                $code, $name, $this->nullable('trade_name'), $this->nullable('email'),
                $this->nullable('phone'), $this->nullable('address'),
                $this->nullable('locality'), $this->nullable('payment_terms'),
            ]);
            $id = (int) $this->pdo->lastInsertId();
            $this->app['audit']->record($this->userId(), 'CREATE', 'clients', $id, null, ['code' => $code]);
            Session::flash('success', 'Cliente creado.');
            redirect_to('clients');
        }
        $clients = $this->pdo->query('SELECT * FROM clients ORDER BY business_name')->fetchAll();
        View::render('clients', $this->data(compact('clients')));
    }

    private function categories(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $name = mb_strtoupper(trim((string) ($_POST['name'] ?? '')));
            if ($name === '') {
                throw new RuntimeException('Ingresá el nombre de la categoría o mesa.');
            }
            $this->pdo->beginTransaction();
            $order = (int) $this->scalar('SELECT COALESCE(MAX(display_order), 0) + 1 FROM categories');
            $this->pdo->prepare('INSERT INTO categories (name, display_order, active) VALUES (?, ?, 1)')
                ->execute([$name, $order]);
            $categoryId = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare(
                'INSERT INTO production_sectors (category_id, name, display_order, active) VALUES (?, ?, ?, 1)'
            )->execute([$categoryId, $name, $order]);
            $this->app['audit']->record($this->userId(), 'CREATE', 'categories', $categoryId, null, ['name' => $name]);
            $this->pdo->commit();
            Session::flash('success', 'Categoría y mesa creadas.');
            redirect_to('categories');
        }
        $categories = $this->pdo->query(
            'SELECT c.*, ps.name AS sector_name
             FROM categories c LEFT JOIN production_sectors ps ON ps.category_id = c.id
             ORDER BY c.display_order, c.name'
        )->fetchAll();
        View::render('categories', $this->data(compact('categories')));
    }

    private function products(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $sector = $this->pdo->prepare('SELECT id FROM production_sectors WHERE category_id = ? AND active = 1');
            $sector->execute([$categoryId]);
            $sectorId = (int) $sector->fetchColumn();
            if ($sectorId < 1 || trim((string) ($_POST['sku'] ?? '')) === '' || trim((string) ($_POST['name'] ?? '')) === '') {
                throw new RuntimeException('Completá SKU, nombre y categoría.');
            }
            $query = $this->pdo->prepare(
                'INSERT INTO products
                 (sku, name, description, category_id, sector_id, sale_unit, base_price,
                  tracks_stock, stock_current, active, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())'
            );
            $query->execute([
                trim((string) $_POST['sku']),
                trim((string) $_POST['name']),
                $this->nullable('description'),
                $categoryId,
                $sectorId,
                trim((string) ($_POST['sale_unit'] ?? 'UN')) ?: 'UN',
                max(0, (float) ($_POST['base_price'] ?? 0)),
                isset($_POST['tracks_stock']) ? 1 : 0,
                max(0, (float) ($_POST['stock_current'] ?? 0)),
            ]);
            $id = (int) $this->pdo->lastInsertId();
            $this->app['audit']->record($this->userId(), 'CREATE', 'products', $id);
            Session::flash('success', 'Producto creado.');
            redirect_to('products');
        }
        $categories = $this->pdo->query('SELECT id, name FROM categories WHERE active = 1 ORDER BY display_order')->fetchAll();
        $products = $this->pdo->query(
            'SELECT p.*, c.name AS category_name FROM products p
             JOIN categories c ON c.id = p.category_id ORDER BY p.name'
        )->fetchAll();
        View::render('products', $this->data(compact('categories', 'products')));
    }

    private function materials(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $action = (string) ($_POST['action'] ?? 'create');
            if ($action === 'adjust') {
                $materialId = (int) ($_POST['material_id'] ?? 0);
                $quantity = round((float) ($_POST['quantity'] ?? 0), 3);
                if ($materialId < 1 || abs($quantity) < 0.0001) {
                    throw new RuntimeException('Seleccioná una materia prima e ingresá una cantidad distinta de cero.');
                }
                $this->pdo->beginTransaction();
                $update = $this->pdo->prepare(
                    'UPDATE raw_materials
                     SET stock_current = stock_current + ?, updated_at = NOW()
                     WHERE id = ? AND stock_current + ? >= 0'
                );
                $update->execute([$quantity, $materialId, $quantity]);
                if ($update->rowCount() !== 1) {
                    throw new RuntimeException('El ajuste dejaría el stock en negativo.');
                }
                $this->pdo->prepare(
                    'INSERT INTO stock_movements
                     (item_type, raw_material_id, movement_type, quantity, reference_type,
                      reference_id, notes, user_id, created_at)
                     VALUES ("RAW_MATERIAL", ?, ?, ?, "manual_adjustment", ?, ?, ?, NOW())'
                )->execute([
                    $materialId,
                    $quantity > 0 ? 'ADJUSTMENT_POSITIVE' : 'ADJUSTMENT_NEGATIVE',
                    $quantity,
                    $materialId,
                    $this->nullable('notes'),
                    $this->userId(),
                ]);
                $this->app['audit']->record($this->userId(), 'STOCK_ADJUST', 'raw_materials', $materialId, null, ['quantity' => $quantity]);
                $this->pdo->commit();
                Session::flash('success', 'Stock ajustado y movimiento registrado.');
            } else {
                $code = trim((string) ($_POST['code'] ?? ''));
                $name = trim((string) ($_POST['name'] ?? ''));
                $unit = trim((string) ($_POST['unit'] ?? ''));
                if ($code === '' || $name === '' || $unit === '') {
                    throw new RuntimeException('Código, nombre y unidad son obligatorios.');
                }
                $this->pdo->prepare(
                    'INSERT INTO raw_materials
                     (code, name, unit, stock_current, stock_minimum, active, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())'
                )->execute([
                    $code, $name, $unit,
                    max(0, (float) ($_POST['stock_current'] ?? 0)),
                    max(0, (float) ($_POST['stock_minimum'] ?? 0)),
                ]);
                $id = (int) $this->pdo->lastInsertId();
                $this->app['audit']->record($this->userId(), 'CREATE', 'raw_materials', $id);
                Session::flash('success', 'Materia prima creada.');
            }
            redirect_to('materials');
        }
        $materials = $this->pdo->query('SELECT * FROM raw_materials ORDER BY name')->fetchAll();
        View::render('materials', $this->data(compact('materials')));
    }

    private function recipes(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $productId = (int) ($_POST['product_id'] ?? 0);
            $materialIds = (array) ($_POST['material_id'] ?? []);
            $quantities = (array) ($_POST['quantity'] ?? []);
            if ($productId < 1) {
                throw new RuntimeException('Seleccioná un producto.');
            }
            $this->pdo->beginTransaction();
            $this->pdo->prepare('UPDATE recipes SET active = 0 WHERE product_id = ?')->execute([$productId]);
            $versionQuery = $this->pdo->prepare('SELECT COALESCE(MAX(version), 0) + 1 FROM recipes WHERE product_id = ?');
            $versionQuery->execute([$productId]);
            $version = (int) $versionQuery->fetchColumn();
            $this->pdo->prepare(
                'INSERT INTO recipes (product_id, version, yield_quantity, active, created_at)
                 VALUES (?, ?, ?, 1, NOW())'
            )->execute([$productId, $version, max(0.001, (float) ($_POST['yield_quantity'] ?? 1))]);
            $recipeId = (int) $this->pdo->lastInsertId();
            $lines = 0;
            foreach ($materialIds as $index => $materialId) {
                $quantity = round((float) ($quantities[$index] ?? 0), 3);
                if ((int) $materialId < 1 || $quantity <= 0) {
                    continue;
                }
                $this->pdo->prepare(
                    'INSERT INTO recipe_items (recipe_id, raw_material_id, quantity, waste_percent)
                     VALUES (?, ?, ?, ?)'
                )->execute([$recipeId, (int) $materialId, $quantity, max(0, (float) ($_POST['waste_percent'][$index] ?? 0))]);
                $lines++;
            }
            if ($lines === 0) {
                throw new RuntimeException('La receta debe tener al menos un ingrediente.');
            }
            $this->app['audit']->record($this->userId(), 'CREATE_VERSION', 'recipes', $recipeId, null, ['version' => $version]);
            $this->pdo->commit();
            Session::flash('success', "Receta versión {$version} creada.");
            redirect_to('recipes');
        }
        $products = $this->pdo->query('SELECT id, sku, name FROM products WHERE active = 1 ORDER BY name')->fetchAll();
        $materials = $this->pdo->query('SELECT id, code, name, unit FROM raw_materials WHERE active = 1 ORDER BY name')->fetchAll();
        $recipes = $this->pdo->query(
            'SELECT r.id, r.version, r.yield_quantity, r.active, p.sku, p.name,
                    GROUP_CONCAT(CONCAT(rm.name, ": ", ri.quantity, " ", rm.unit) ORDER BY rm.name SEPARATOR " · ") AS ingredients
             FROM recipes r JOIN products p ON p.id = r.product_id
             LEFT JOIN recipe_items ri ON ri.recipe_id = r.id
             LEFT JOIN raw_materials rm ON rm.id = ri.raw_material_id
             GROUP BY r.id, r.version, r.yield_quantity, r.active, p.sku, p.name
             ORDER BY p.name, r.version DESC'
        )->fetchAll();
        View::render('recipes', $this->data(compact('products', 'materials', 'recipes')));
    }

    private function orders(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $action = (string) ($_POST['action'] ?? 'create');
            $orderId = (int) ($_POST['order_id'] ?? 0);
            if ($action === 'confirm') {
                $this->app['orders']->confirm($orderId, $this->userId());
                Session::flash('success', 'Pedido confirmado.');
            } elseif ($action === 'release') {
                if (!$this->auth->can('production.manage')) {
                    throw new RuntimeException('No tenés permiso para liberar producción.');
                }
                $this->app['orders']->releaseToProduction($orderId, $this->userId());
                Session::flash('success', 'Pedido liberado a producción y stock descontado.');
            } else {
                $items = [];
                foreach ((array) ($_POST['product_id'] ?? []) as $index => $productId) {
                    if ((int) $productId < 1 && (float) ($_POST['quantity'][$index] ?? 0) <= 0) {
                        continue;
                    }
                    $items[] = ['product_id' => $productId, 'quantity' => $_POST['quantity'][$index] ?? 0];
                }
                $orderId = $this->app['orders']->create(
                    (int) ($_POST['client_id'] ?? 0),
                    $items,
                    $this->nullable('requested_date'),
                    (string) ($_POST['notes'] ?? ''),
                    $this->userId()
                );
                Session::flash('success', "Pedido creado con ID {$orderId}.");
            }
            redirect_to('orders');
        }
        $clients = $this->pdo->query('SELECT id, code, business_name FROM clients WHERE active = 1 ORDER BY business_name')->fetchAll();
        $products = $this->pdo->query('SELECT id, sku, name, base_price FROM products WHERE active = 1 ORDER BY name')->fetchAll();
        $orders = $this->pdo->query(
            'SELECT o.*, c.business_name FROM orders o JOIN clients c ON c.id = o.client_id ORDER BY o.id DESC'
        )->fetchAll();
        View::render('orders', $this->data(compact('clients', 'products', 'orders')));
    }

    private function production(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            if ((string) ($_POST['action'] ?? '') === 'release') {
                $this->app['orders']->releaseToProduction((int) ($_POST['order_id'] ?? 0), $this->userId());
                Session::flash('success', 'Pedido liberado y materias primas descontadas.');
            } else {
                $this->app['orders']->finishProductionOrder((int) ($_POST['production_order_id'] ?? 0), $this->userId());
                Session::flash('success', 'Orden terminada.');
            }
            redirect_to('production');
        }
        $confirmedOrders = $this->pdo->query(
            'SELECT o.id, o.code, o.requested_date, c.business_name
             FROM orders o JOIN clients c ON c.id = o.client_id
             WHERE o.status = "CONFIRMADO" ORDER BY o.id'
        )->fetchAll();
        $productionOrders = $this->pdo->query(
            'SELECT po.*, o.code AS order_code, ps.name AS sector_name,
                    COUNT(poi.id) AS item_count, SUM(poi.planned_quantity) AS total_quantity
             FROM production_orders po
             JOIN orders o ON o.id = po.order_id
             JOIN production_sectors ps ON ps.id = po.sector_id
             LEFT JOIN production_order_items poi ON poi.production_order_id = po.id
             GROUP BY po.id, o.code, ps.name ORDER BY po.id DESC'
        )->fetchAll();
        View::render('production', $this->data(compact('confirmedOrders', 'productionOrders')));
    }

    private function deliveries(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $action = (string) ($_POST['action'] ?? 'create');
            if ($action === 'dispatch') {
                if (!$this->auth->can('deliveries.dispatch')) {
                    throw new RuntimeException('No tenés permiso para confirmar cargas.');
                }
                $this->app['deliveries']->dispatch(
                    (int) ($_POST['delivery_id'] ?? 0),
                    (string) ($_POST['vehicle_route'] ?? ''),
                    $this->userId()
                );
                Session::flash('success', 'Carga confirmada y pedido actualizado.');
            } else {
                $quantities = [];
                foreach ((array) ($_POST['order_item_id'] ?? []) as $index => $itemId) {
                    $quantities[(int) $itemId] = $_POST['quantity'][$index] ?? 0;
                }
                $this->app['deliveries']->create(
                    (int) ($_POST['order_id'] ?? 0),
                    $quantities,
                    $this->nullable('scheduled_date'),
                    (string) ($_POST['notes'] ?? ''),
                    $this->userId()
                );
                Session::flash('success', 'Entrega parcial preparada y remito generado.');
            }
            redirect_to('deliveries');
        }
        $noteId = (int) ($_GET['note_id'] ?? 0);
        if ($noteId > 0) {
            $noteQuery = $this->pdo->prepare(
                'SELECT dn.number, dn.issued_at, d.code AS delivery_code, d.scheduled_date,
                        d.loaded_at, d.vehicle_route, o.code AS order_code,
                        c.business_name, c.address, c.locality
                 FROM delivery_notes dn
                 JOIN deliveries d ON d.id = dn.delivery_id
                 JOIN orders o ON o.id = d.order_id
                 JOIN clients c ON c.id = o.client_id
                 WHERE dn.id = ?'
            );
            $noteQuery->execute([$noteId]);
            $note = $noteQuery->fetch();
            if (!$note) {
                throw new RuntimeException('El remito no existe.');
            }
            $noteItems = $this->pdo->prepare(
                'SELECT oi.sku, oi.description, di.quantity
                 FROM delivery_notes dn
                 JOIN delivery_items di ON di.delivery_id = dn.delivery_id
                 JOIN order_items oi ON oi.id = di.order_item_id
                 WHERE dn.id = ? ORDER BY oi.id'
            );
            $noteItems->execute([$noteId]);
            $noteItems = $noteItems->fetchAll();
            View::render('delivery_note', $this->data(compact('note', 'noteItems')));
            return;
        }
        $readyOrders = $this->pdo->query(
            'SELECT id, code FROM orders WHERE status IN ("LISTO", "ENTREGA_PARCIAL") ORDER BY id DESC'
        )->fetchAll();
        $selectedOrder = (int) ($_GET['order_id'] ?? ($readyOrders[0]['id'] ?? 0));
        $orderItems = [];
        if ($selectedOrder > 0) {
            $items = $this->pdo->prepare(
                'SELECT id, description, quantity, dispatched_quantity,
                        quantity - dispatched_quantity AS pending
                 FROM order_items WHERE order_id = ?'
            );
            $items->execute([$selectedOrder]);
            $orderItems = $items->fetchAll();
        }
        $deliveries = $this->pdo->query(
            'SELECT d.*, o.code AS order_code, dn.id AS note_id, dn.number AS note_number
             FROM deliveries d JOIN orders o ON o.id = d.order_id
             LEFT JOIN delivery_notes dn ON dn.delivery_id = d.id
             ORDER BY d.id DESC'
        )->fetchAll();
        View::render('deliveries', $this->data(compact('readyOrders', 'selectedOrder', 'orderItems', 'deliveries')));
    }

    private function reports(): void
    {
        $ordersByStatus = $this->pdo->query(
            'SELECT status, COUNT(*) AS quantity, SUM(total) AS total FROM orders GROUP BY status ORDER BY status'
        )->fetchAll();
        $stock = $this->pdo->query(
            'SELECT code, name, unit, stock_current, stock_minimum
             FROM raw_materials ORDER BY stock_current <= stock_minimum DESC, name'
        )->fetchAll();
        $consumption = $this->pdo->query(
            'SELECT rm.name, rm.unit, ABS(SUM(sm.quantity)) AS consumed
             FROM stock_movements sm JOIN raw_materials rm ON rm.id = sm.raw_material_id
             WHERE sm.movement_type = "CONSUMPTION_PRODUCTION"
             GROUP BY rm.id, rm.name, rm.unit ORDER BY consumed DESC LIMIT 20'
        )->fetchAll();
        View::render('reports', $this->data(compact('ordersByStatus', 'stock', 'consumption')));
    }

    private function audit(): void
    {
        $events = $this->pdo->query(
            'SELECT a.*, u.name AS user_name FROM audit_log a
             LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 200'
        )->fetchAll();
        View::render('audit', $this->data(compact('events')));
    }

    private function users(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validatePost();
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $roleId = (int) ($_POST['role_id'] ?? 0);
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 || $roleId < 1) {
                throw new RuntimeException('Completá nombre, correo, rol y una contraseña de al menos 12 caracteres.');
            }
            $this->pdo->beginTransaction();
            $this->pdo->prepare(
                'INSERT INTO users (name, email, password_hash, active, created_at, updated_at)
                 VALUES (?, ?, ?, 1, NOW(), NOW())'
            )->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$userId, $roleId]);
            $this->app['audit']->record($this->userId(), 'CREATE', 'users', $userId, null, ['email' => $email]);
            $this->pdo->commit();
            Session::flash('success', 'Usuario creado.');
            redirect_to('users');
        }
        $users = $this->pdo->query(
            'SELECT u.id, u.name, u.email, u.active, u.last_login_at,
                    GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ", ") AS roles
             FROM users u LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             GROUP BY u.id, u.name, u.email, u.active, u.last_login_at ORDER BY u.name'
        )->fetchAll();
        $roles = $this->pdo->query('SELECT id, name FROM roles ORDER BY name')->fetchAll();
        View::render('users', $this->data(compact('users', 'roles')));
    }

    private function data(array $data = []): array
    {
        return $data + [
            'app' => $this->app,
            'auth' => $this->auth,
            'user' => $this->auth->user(),
            'flash' => Session::pullFlash(),
        ];
    }

    private function validatePost(): void
    {
        $this->requirePost();
        Csrf::validate($_POST['csrf'] ?? null);
    }

    private function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new RuntimeException('Método no permitido.');
        }
    }

    private function nullable(string $key): ?string
    {
        $value = trim((string) ($_POST[$key] ?? ''));
        return $value === '' ? null : $value;
    }

    private function scalar(string $sql): mixed
    {
        return $this->pdo->query($sql)->fetchColumn();
    }

    private function userId(): int
    {
        return (int) ($this->auth->user()['id'] ?? 0);
    }
}
