<header class="page-header"><div><span>Producción</span><h1>Recetas versionadas</h1></div><p>Una receta utilizada no se modifica: se crea una versión nueva.</p></header>
<section class="panel"><h2>Nueva versión</h2><form method="post" class="form-stack"><?= csrf_field() ?>
<div class="form-grid"><label>Producto<select name="product_id" required><option value="">Seleccionar</option><?php foreach ($products as $p): ?><option value="<?= h($p['id']) ?>"><?= h($p['sku'] . ' · ' . $p['name']) ?></option><?php endforeach; ?></select></label><label>Rendimiento<input name="yield_quantity" type="number" min="0.001" step="0.001" value="1" required></label></div>
<div class="repeat-grid"><strong>Ingrediente</strong><strong>Cantidad</strong><strong>Merma %</strong>
<?php for ($i = 0; $i < 4; $i++): ?><select name="material_id[]"><option value="">Seleccionar</option><?php foreach ($materials as $m): ?><option value="<?= h($m['id']) ?>"><?= h($m['name'] . ' (' . $m['unit'] . ')') ?></option><?php endforeach; ?></select><input name="quantity[]" type="number" min="0" step="0.001"><input name="waste_percent[]" type="number" min="0" step="0.001" value="0"><?php endfor; ?>
</div><button>Guardar nueva versión</button></form></section>
<section class="panel"><h2>Recetas</h2><div class="table-wrap"><table><thead><tr><th>Producto</th><th>Versión</th><th>Rendimiento</th><th>Ingredientes</th><th>Estado</th></tr></thead><tbody>
<?php foreach ($recipes as $row): ?><tr><td><?= h($row['sku'] . ' · ' . $row['name']) ?></td><td>v<?= h($row['version']) ?></td><td><?= h($row['yield_quantity']) ?></td><td><?= h($row['ingredients']) ?></td><td><span class="status"><?= $row['active'] ? 'Vigente' : 'Histórica' ?></span></td></tr><?php endforeach; ?>
</tbody></table></div></section>

