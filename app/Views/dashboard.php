<header class="page-header"><div><span>Hoy</span><h1>Resumen operativo</h1></div><p>Estado general de pedidos, producción y stock.</p></header>
<section class="metric-grid">
    <?php foreach ($metrics as $label => $value): ?>
        <article class="metric"><strong><?= h($value) ?></strong><span><?= h($label) ?></span></article>
    <?php endforeach; ?>
</section>
<section class="panel">
    <div class="panel-title"><h2>Pedidos recientes</h2><a href="<?= route_url('orders') ?>">Ver todos</a></div>
    <div class="table-wrap"><table><thead><tr><th>Código</th><th>Cliente</th><th>Fecha</th><th>Estado</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($recent as $row): ?><tr><td><?= h($row['code']) ?></td><td><?= h($row['business_name']) ?></td><td><?= h($row['order_date']) ?></td><td><span class="status"><?= h($row['status']) ?></span></td><td>$ <?= number_format((float) $row['total'], 2, ',', '.') ?></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="empty">Todavía no hay pedidos.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

