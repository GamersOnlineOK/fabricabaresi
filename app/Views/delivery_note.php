<div class="print-actions"><a class="button" href="<?= route_url('deliveries') ?>">Volver</a><button id="print-note" type="button">Imprimir remito</button></div>
<article class="delivery-note">
    <header><div><small>Fábrica Baresi</small><h1>Remito</h1></div><div class="note-number"><span>Número</span><strong><?= h($note['number']) ?></strong><small><?= h($note['issued_at']) ?></small></div></header>
    <section class="note-data"><div><span>Cliente</span><strong><?= h($note['business_name']) ?></strong><p><?= h(trim(($note['address'] ?? '') . ' ' . ($note['locality'] ?? ''))) ?></p></div><div><span>Pedido</span><strong><?= h($note['order_code']) ?></strong><p>Entrega <?= h($note['delivery_code']) ?></p></div></section>
    <table><thead><tr><th>SKU</th><th>Descripción</th><th>Cantidad</th></tr></thead><tbody><?php foreach ($noteItems as $item): ?><tr><td><?= h($item['sku']) ?></td><td><?= h($item['description']) ?></td><td><?= h($item['quantity']) ?></td></tr><?php endforeach; ?></tbody></table>
    <footer><div>Preparado por</div><div>Transportista</div><div>Recibí conforme</div></footer>
</article>
<script src="assets/app.js" defer></script>
