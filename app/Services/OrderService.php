<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use PDO;
use RuntimeException;
use Throwable;

final class OrderService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly Audit $audit
    ) {
    }

    public function create(int $clientId, array $items, ?string $requestedDate, string $notes, int $userId): int
    {
        if ($clientId < 1 || $items === []) {
            throw new RuntimeException('Seleccioná un cliente y al menos un producto.');
        }

        $this->pdo->beginTransaction();
        try {
            $code = 'PED-' . date('Ymd-His') . '-' . random_int(100, 999);
            $order = $this->pdo->prepare(
                'INSERT INTO orders
                 (code, client_id, status, origin, order_date, requested_date, notes,
                  subtotal, total, created_by, created_at, updated_at)
                 VALUES (?, ?, "RECIBIDO", "INTERNO", CURDATE(), ?, ?, 0, 0, ?, NOW(), NOW())'
            );
            $order->execute([$code, $clientId, $requestedDate ?: null, trim($notes) ?: null, $userId]);
            $orderId = (int) $this->pdo->lastInsertId();
            $total = 0.0;

            $productQuery = $this->pdo->prepare(
                'SELECT id, sku, name, base_price FROM products WHERE id = ? AND active = 1'
            );
            $itemQuery = $this->pdo->prepare(
                'INSERT INTO order_items
                 (order_id, product_id, sku, description, quantity, unit_price, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $quantity = round((float) ($item['quantity'] ?? 0), 3);
                if ($productId < 1 || $quantity <= 0) {
                    throw new RuntimeException('Todos los renglones deben tener producto y cantidad positiva.');
                }
                $productQuery->execute([$productId]);
                $product = $productQuery->fetch();
                if (!$product) {
                    throw new RuntimeException('Uno de los productos ya no está disponible.');
                }
                $subtotal = round($quantity * (float) $product['base_price'], 2);
                $itemQuery->execute([
                    $orderId,
                    $productId,
                    $product['sku'],
                    $product['name'],
                    $quantity,
                    $product['base_price'],
                    $subtotal,
                ]);
                $total += $subtotal;
            }

            $this->pdo->prepare('UPDATE orders SET subtotal = ?, total = ? WHERE id = ?')
                ->execute([$total, $total, $orderId]);
            $this->history($orderId, null, 'RECIBIDO', $userId, 'Pedido creado');
            $this->audit->record($userId, 'CREATE', 'orders', $orderId, null, ['code' => $code, 'total' => $total]);
            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function confirm(int $orderId, int $userId): void
    {
        $this->transition($orderId, 'RECIBIDO', 'CONFIRMADO', $userId, 'Pedido revisado y confirmado');
    }

    public function releaseToProduction(int $orderId, int $userId): void
    {
        $this->pdo->beginTransaction();
        try {
            $order = $this->lockedOrder($orderId);
            if ($order['status'] !== 'CONFIRMADO') {
                throw new RuntimeException('Sólo se puede liberar un pedido confirmado.');
            }

            $items = $this->pdo->prepare(
                'SELECT oi.*, p.sector_id
                 FROM order_items oi JOIN products p ON p.id = oi.product_id
                 WHERE oi.order_id = ? ORDER BY oi.id FOR UPDATE'
            );
            $items->execute([$orderId]);
            $orderItems = $items->fetchAll();
            $productionOrders = [];

            foreach ($orderItems as $item) {
                $recipeQuery = $this->pdo->prepare(
                    'SELECT id, yield_quantity FROM recipes
                     WHERE product_id = ? AND active = 1 ORDER BY version DESC LIMIT 1'
                );
                $recipeQuery->execute([$item['product_id']]);
                $recipe = $recipeQuery->fetch();
                if (!$recipe) {
                    throw new RuntimeException("El producto {$item['description']} no tiene receta vigente.");
                }

                $sectorId = (int) $item['sector_id'];
                if (!isset($productionOrders[$sectorId])) {
                    $code = 'OP-' . $orderId . '-' . $sectorId;
                    $createProduction = $this->pdo->prepare(
                        'INSERT INTO production_orders
                         (code, order_id, sector_id, status, planned_date, created_by, created_at)
                         VALUES (?, ?, ?, "PENDIENTE", ?, ?, NOW())'
                    );
                    $createProduction->execute([$code, $orderId, $sectorId, $order['requested_date'], $userId]);
                    $productionOrders[$sectorId] = (int) $this->pdo->lastInsertId();
                }

                $createItem = $this->pdo->prepare(
                    'INSERT INTO production_order_items
                     (production_order_id, order_item_id, product_id, recipe_id, planned_quantity, status)
                     VALUES (?, ?, ?, ?, ?, "PENDIENTE")'
                );
                $createItem->execute([
                    $productionOrders[$sectorId],
                    $item['id'],
                    $item['product_id'],
                    $recipe['id'],
                    $item['quantity'],
                ]);
                $productionItemId = (int) $this->pdo->lastInsertId();

                $ingredients = $this->pdo->prepare(
                    'SELECT ri.raw_material_id, ri.quantity, ri.waste_percent, rm.name, rm.stock_current
                     FROM recipe_items ri
                     JOIN raw_materials rm ON rm.id = ri.raw_material_id
                     WHERE ri.recipe_id = ? FOR UPDATE'
                );
                $ingredients->execute([$recipe['id']]);
                foreach ($ingredients->fetchAll() as $ingredient) {
                    $yield = max((float) $recipe['yield_quantity'], 0.001);
                    $required = round(
                        ((float) $ingredient['quantity'] * ((float) $item['quantity'] / $yield))
                        * (1 + ((float) $ingredient['waste_percent'] / 100)),
                        3
                    );
                    if ((float) $ingredient['stock_current'] < $required) {
                        throw new RuntimeException(
                            "Stock insuficiente de {$ingredient['name']}: requiere {$required}."
                        );
                    }
                    $this->pdo->prepare(
                        'UPDATE raw_materials SET stock_current = stock_current - ?, updated_at = NOW() WHERE id = ?'
                    )->execute([$required, $ingredient['raw_material_id']]);
                    $this->pdo->prepare(
                        'INSERT INTO stock_movements
                         (item_type, raw_material_id, movement_type, quantity, reference_type,
                          reference_id, notes, user_id, created_at)
                         VALUES ("RAW_MATERIAL", ?, "CONSUMPTION_PRODUCTION", ?, "production_order_item", ?, ?, ?, NOW())'
                    )->execute([
                        $ingredient['raw_material_id'],
                        -$required,
                        $productionItemId,
                        'Consumo teórico al liberar pedido',
                        $userId,
                    ]);
                }
            }

            $this->pdo->prepare('UPDATE orders SET status = "EN_PRODUCCION", updated_at = NOW() WHERE id = ?')
                ->execute([$orderId]);
            $this->history($orderId, 'CONFIRMADO', 'EN_PRODUCCION', $userId, 'Liberado a producción');
            $this->audit->record($userId, 'RELEASE_PRODUCTION', 'orders', $orderId);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function finishProductionOrder(int $productionOrderId, int $userId): void
    {
        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare(
                'SELECT po.*, o.status AS order_status
                 FROM production_orders po JOIN orders o ON o.id = po.order_id
                 WHERE po.id = ? FOR UPDATE'
            );
            $query->execute([$productionOrderId]);
            $productionOrder = $query->fetch();
            if (!$productionOrder || $productionOrder['status'] === 'TERMINADA') {
                throw new RuntimeException('La orden de producción no existe o ya fue terminada.');
            }

            $this->pdo->prepare(
                'UPDATE production_order_items
                 SET produced_quantity = planned_quantity, status = "TERMINADA"
                 WHERE production_order_id = ?'
            )->execute([$productionOrderId]);
            $this->pdo->prepare(
                'UPDATE order_items oi
                 JOIN production_order_items poi ON poi.order_item_id = oi.id
                 SET oi.produced_quantity = poi.produced_quantity
                 WHERE poi.production_order_id = ?'
            )->execute([$productionOrderId]);
            $this->pdo->prepare(
                'UPDATE production_orders SET status = "TERMINADA", finished_at = NOW() WHERE id = ?'
            )->execute([$productionOrderId]);

            $pending = $this->pdo->prepare(
                'SELECT COUNT(*) FROM production_orders WHERE order_id = ? AND status <> "TERMINADA"'
            );
            $pending->execute([$productionOrder['order_id']]);
            if ((int) $pending->fetchColumn() === 0) {
                $this->pdo->prepare('UPDATE orders SET status = "LISTO", updated_at = NOW() WHERE id = ?')
                    ->execute([$productionOrder['order_id']]);
                $this->history((int) $productionOrder['order_id'], 'EN_PRODUCCION', 'LISTO', $userId, 'Producción completada');
            }
            $this->audit->record($userId, 'FINISH', 'production_orders', $productionOrderId);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function transition(
        int $orderId,
        string $from,
        string $to,
        int $userId,
        string $reason
    ): void {
        $this->pdo->beginTransaction();
        try {
            $order = $this->lockedOrder($orderId);
            if ($order['status'] !== $from) {
                throw new RuntimeException("El pedido debe estar en estado {$from}.");
            }
            $this->pdo->prepare('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$to, $orderId]);
            $this->history($orderId, $from, $to, $userId, $reason);
            $this->audit->record($userId, 'STATUS_CHANGE', 'orders', $orderId, ['status' => $from], ['status' => $to]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function lockedOrder(int $orderId): array
    {
        $query = $this->pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $query->execute([$orderId]);
        $order = $query->fetch();
        if (!$order) {
            throw new RuntimeException('El pedido no existe.');
        }
        return $order;
    }

    private function history(
        int $orderId,
        ?string $from,
        string $to,
        int $userId,
        string $reason
    ): void {
        $this->pdo->prepare(
            'INSERT INTO order_status_history
             (order_id, previous_status, new_status, user_id, reason, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        )->execute([$orderId, $from, $to, $userId, $reason]);
    }
}

