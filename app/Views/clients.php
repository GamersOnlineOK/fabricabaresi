<header class="page-header"><div><span>Comercial</span><h1>Clientes</h1></div><p>Datos de facturación, contacto y entrega.</p></header>
<div class="split">
<section class="panel"><h2>Nuevo cliente</h2><form method="post" class="form-stack"><?= csrf_field() ?>
<div class="form-grid"><label>Código<input name="code" required></label><label>Razón social<input name="business_name" required></label></div>
<div class="form-grid"><label>Nombre comercial<input name="trade_name"></label><label>Correo<input name="email" type="email"></label></div>
<div class="form-grid"><label>Teléfono<input name="phone"></label><label>Localidad<input name="locality"></label></div>
<label>Dirección<input name="address"></label><label>Condición de pago<input name="payment_terms"></label><button>Crear cliente</button>
</form></section>
<section class="panel"><h2>Clientes registrados</h2><div class="table-wrap"><table><thead><tr><th>Código</th><th>Razón social</th><th>Contacto</th></tr></thead><tbody>
<?php foreach ($clients as $row): ?><tr><td><?= h($row['code']) ?></td><td><strong><?= h($row['business_name']) ?></strong><small><?= h($row['locality']) ?></small></td><td><?= h($row['email'] ?: $row['phone']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>

