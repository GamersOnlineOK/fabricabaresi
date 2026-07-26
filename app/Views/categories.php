<header class="page-header"><div><span>Producción</span><h1>Categorías y mesas</h1></div><p>Cada categoría determina la mesa responsable.</p></header>
<div class="split narrow-left"><section class="panel"><h2>Nueva categoría</h2><form method="post" class="form-stack"><?= csrf_field() ?><label>Nombre<input name="name" required></label><button>Crear categoría y mesa</button></form></section>
<section class="panel"><h2>Mesas activas</h2><div class="table-wrap"><table><thead><tr><th>Orden</th><th>Categoría</th><th>Mesa</th></tr></thead><tbody>
<?php foreach ($categories as $row): ?><tr><td><?= h($row['display_order']) ?></td><td><?= h($row['name']) ?></td><td><?= h($row['sector_name']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>

