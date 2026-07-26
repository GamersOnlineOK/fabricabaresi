<header class="page-header"><div><span>Comercial</span><h1>Pedidos</h1></div><p>El precio queda congelado al crear cada renglón.</p></header>
<section class="panel"><h2>Nuevo pedido</h2><form method="post" class="form-stack"><?= csrf_field() ?><input type="hidden" name="action" value="create">
<div class="form-grid"><label>Cliente<select name="client_id" required><option value="">Seleccionar</option><?php foreach ($clients as $c): ?><option value="<?= h($c['id']) ?>"><?= h($c['code'] . ' · ' . $c['business_name']) ?></option><?php endforeach; ?></select></label><label>Fecha solicitada<input name="requested_date" type="date"></label></div>
<div class="order-lines"><strong>Producto</strong><strong>Cantidad</strong><?php for ($i = 0; $i < 5; $i++): ?><select name="product_id[]"><option value="">Seleccionar</option><?php foreach ($products as $p): ?><option value="<?= h($p['id']) ?>"><?= h($p['sku'] . ' · ' . $p['name'] . ' · $' . $p['base_price']) ?></option><?php endforeach; ?></select><input name="quantity[]" type="number" min="0" step="0.001"><?php endfor; ?></div>
<label>Notas<textarea name="notes"></textarea></label><button>Crear pedido recibido</button></form></section>
<section class="panel"><h2>Circuito de pedidos</h2><div class="table-wrap"><table><thead><tr><th>Pedido</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th><th>Acción</th></tr></thead><tbody>
<?php foreach ($orders as $row): ?><tr><td><strong><?= h($row['code']) ?></strong></td><td><?= h($row['business_name']) ?></td><td><?= h($row['order_date']) ?></td><td>$ <?= number_format((float) $row['total'], 2, ',', '.') ?></td><td><span class="status"><?= h($row['status']) ?></span></td><td>
<?php if ($row['status'] === 'RECIBIDO'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="confirm"><input type="hidden" name="order_id" value="<?= h($row['id']) ?>"><button class="small">Confirmar</button></form>
<?php elseif ($row['status'] === 'CONFIRMADO' && $auth->can('production.manage')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="release"><input type="hidden" name="order_id" value="<?= h($row['id']) ?>"><button class="small">Liberar a producción</button></form>
<?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>

