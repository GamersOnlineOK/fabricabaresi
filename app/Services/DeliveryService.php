<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use PDO;
use RuntimeException;
use Throwable;

final class DeliveryService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly Audit $audit
    ) {
    }

    public function create(int $orderId, array $quantities, ?string $date, string $notes, int $userId): int
    {
        $this->pdo->beginTransaction();
        try {
            $orderQuery = $this->pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $orderQuery->execute([$orderId]);
            $order = $orderQuery->fetch();
            if (!$order || !in_array($order['status'], ['LISTO', 'ENTREGA_PARCIAL'], true)) {
                throw new RuntimeException('El pedido todavía no está listo para entregar.');
            }

            $code = 'ENT-' . date('Ymd-His') . '-' . random_int(100, 999);
            $create = $this->pdo->prepare(
                'INSERT INTO deliveries
                 (code, order_id, status, scheduled_date, notes, created_by, created_at)
                 VALUES (?, ?, "PREPARADA", ?, ?, ?, NOW())'
            );
            $create->execute([$code, $orderId, $date ?: null, trim($notes) ?: null, $userId]);
            $deliveryId = (int) $this->pdo->lastInsertId();
            $lines = 0;

            $items = $this->pdo->prepare(
                'SELECT id, quantity, dispatched_quantity FROM order_items WHERE order_id = ? FOR UPDATE'
            );
            $items->execute([$orderId]);
            foreach ($items->fetchAll() as $item) {
                $quantity = round((float) ($quantities[(int) $item['id']] ?? 0), 3);
                if ($quantity <= 0) {
                    continue;
                }
                $pending = (float) $item['quantity'] - (float) $item['dispatched_quantity'];
                $prepared = $this->pdo->prepare(
                    'SELECT COALESCE(SUM(di.quantity), 0)
                     FROM delivery_items di JOIN deliveries d ON d.id = di.delivery_id
                     WHERE di.order_item_id = ? AND d.status = "PREPARADA"'
                );
                $prepared->execute([$item['id']]);
                $available = $pending - (float) $prepared->fetchColumn();
                if ($quantity > $available + 0.0001) {
                    throw new RuntimeException('Una cantidad de entrega supera lo pendiente.');
                }
                $this->pdo->prepare(
                    'INSERT INTO delivery_items (delivery_id, order_item_id, quantity) VALUES (?, ?, ?)'
                )->execute([$deliveryId, $item['id'], $quantity]);
                $lines++;
            }
            if ($lines === 0) {
                throw new RuntimeException('Ingresá al menos una cantidad a entregar.');
            }

            $number = 'R-' . str_pad((string) $deliveryId, 8, '0', STR_PAD_LEFT);
            $this->pdo->prepare(
                'INSERT INTO delivery_notes (number, delivery_id, issued_at, created_by)
                 VALUES (?, ?, NOW(), ?)'
            )->execute([$number, $deliveryId, $userId]);
            $this->audit->record($userId, 'CREATE', 'deliveries', $deliveryId, null, ['code' => $code]);
            $this->pdo->commit();
            return $deliveryId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function dispatch(int $deliveryId, string $vehicleRoute, int $userId): void
    {
        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare(
                'SELECT d.*, o.status AS order_status FROM deliveries d
                 JOIN orders o ON o.id = d.order_id WHERE d.id = ? FOR UPDATE'
            );
            $query->execute([$deliveryId]);
            $delivery = $query->fetch();
            if (!$delivery || $delivery['status'] !== 'PREPARADA') {
                throw new RuntimeException('La entrega no existe o ya fue cargada.');
            }

            $items = $this->pdo->prepare(
                'SELECT di.*, oi.quantity AS ordered, oi.dispatched_quantity, oi.product_id, p.tracks_stock
                 FROM delivery_items di
                 JOIN order_items oi ON oi.id = di.order_item_id
                 JOIN products p ON p.id = oi.product_id
                 WHERE di.delivery_id = ? FOR UPDATE'
            );
            $items->execute([$deliveryId]);
            foreach ($items->fetchAll() as $item) {
                $newDispatched = (float) $item['dispatched_quantity'] + (float) $item['quantity'];
                if ($newDispatched > (float) $item['ordered'] + 0.0001) {
                    throw new RuntimeException('La carga supera la cantidad pedida.');
                }
                $this->pdo->prepare(
                    'UPDATE order_items SET dispatched_quantity = dispatched_quantity + ? WHERE id = ?'
                )->execute([$item['quantity'], $item['order_item_id']]);
                if ((int) $item['tracks_stock'] === 1) {
                    $updated = $this->pdo->prepare(
                        'UPDATE products SET stock_current = stock_current - ?, updated_at = NOW()
                         WHERE id = ? AND stock_current >= ?'
                    );
                    $updated->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
                    if ($updated->rowCount() !== 1) {
                        throw new RuntimeException('Stock insuficiente de producto terminado.');
                    }
                    $this->pdo->prepare(
                        'INSERT INTO stock_movements
                         (item_type, product_id, movement_type, quantity, reference_type,
                          reference_id, user_id, created_at)
                         VALUES ("PRODUCT", ?, "DISPATCH", ?, "delivery", ?, ?, NOW())'
                    )->execute([$item['product_id'], -(float) $item['quantity'], $deliveryId, $userId]);
                }
            }

            $pending = $this->pdo->prepare(
                'SELECT COUNT(*) FROM order_items WHERE order_id = ? AND dispatched_quantity < quantity'
            );
            $pending->execute([$delivery['order_id']]);
            $newStatus = (int) $pending->fetchColumn() === 0 ? 'DESPACHADO' : 'ENTREGA_PARCIAL';
            $this->pdo->prepare(
                'UPDATE deliveries SET status = "DESPACHADA", loaded_at = NOW(), vehicle_route = ? WHERE id = ?'
            )->execute([trim($vehicleRoute) ?: null, $deliveryId]);
            $this->pdo->prepare('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$newStatus, $delivery['order_id']]);
            $this->pdo->prepare(
                'INSERT INTO order_status_history
                 (order_id, previous_status, new_status, user_id, reason, created_at)
                 VALUES (?, ?, ?, ?, "Carga física confirmada", NOW())'
            )->execute([$delivery['order_id'], $delivery['order_status'], $newStatus, $userId]);
            $this->audit->record($userId, 'DISPATCH', 'deliveries', $deliveryId, null, ['vehicle_route' => $vehicleRoute]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}

