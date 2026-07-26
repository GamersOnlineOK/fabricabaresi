<header class="page-header"><div><span>Catálogo</span><h1>Productos</h1></div><p>Precio vigente, categoría y control de stock terminado.</p></header>
<div class="split"><section class="panel"><h2>Nuevo producto</h2><form method="post" class="form-stack"><?= csrf_field() ?>
<div class="form-grid"><label>SKU<input name="sku" required></label><label>Nombre<input name="name" required></label></div>
<label>Categoría<select name="category_id" required><option value="">Seleccionar</option><?php foreach ($categories as $category): ?><option value="<?= h($category['id']) ?>"><?= h($category['name']) ?></option><?php endforeach; ?></select></label>
<div class="form-grid"><label>Unidad<input name="sale_unit" value="UN" required></label><label>Precio base<input name="base_price" type="number" min="0" step="0.01" required></label></div>
<label>Descripción<textarea name="description"></textarea></label><label class="check"><input type="checkbox" name="tracks_stock"> Controlar stock terminado</label><label>Stock inicial<input name="stock_current" type="number" min="0" step="0.001" value="0"></label><button>Crear producto</button>
</form></section><section class="panel"><h2>Productos activos</h2><div class="table-wrap"><table><thead><tr><th>SKU</th><th>Producto</th><th>Mesa</th><th>Precio</th></tr></thead><tbody>
<?php foreach ($products as $row): ?><tr><td><?= h($row['sku']) ?></td><td><?= h($row['name']) ?></td><td><?= h($row['category_name']) ?></td><td>$ <?= number_format((float) $row['base_price'], 2, ',', '.') ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>

