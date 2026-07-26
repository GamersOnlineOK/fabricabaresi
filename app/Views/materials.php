<header class="page-header"><div><span>Abastecimiento</span><h1>Materias primas</h1></div><p>El stock sólo cambia mediante movimientos auditables.</p></header>
<div class="split"><section class="panel"><h2>Nueva materia prima</h2><form method="post" class="form-stack"><?= csrf_field() ?><input type="hidden" name="action" value="create">
<div class="form-grid"><label>Código<input name="code" required></label><label>Nombre<input name="name" required></label></div>
<div class="form-grid"><label>Unidad<input name="unit" placeholder="kg, g, l, un" required></label><label>Stock mínimo<input name="stock_minimum" type="number" min="0" step="0.001" value="0"></label></div>
<label>Stock inicial<input name="stock_current" type="number" min="0" step="0.001" value="0"></label><button>Crear materia prima</button></form>
<hr><h2>Ajustar stock</h2><form method="post" class="form-stack"><?= csrf_field() ?><input type="hidden" name="action" value="adjust">
<label>Materia prima<select name="material_id" required><option value="">Seleccionar</option><?php foreach ($materials as $row): ?><option value="<?= h($row['id']) ?>"><?= h($row['code'] . ' · ' . $row['name']) ?></option><?php endforeach; ?></select></label>
<label>Cantidad (+ ingreso / − egreso)<input name="quantity" type="number" step="0.001" required></label><label>Motivo<input name="notes" required></label><button>Ajustar y registrar</button></form>
</section><section class="panel"><h2>Stock actual</h2><div class="table-wrap"><table><thead><tr><th>Código</th><th>Materia prima</th><th>Stock</th><th>Mínimo</th></tr></thead><tbody>
<?php foreach ($materials as $row): ?><tr class="<?= (float) $row['stock_current'] <= (float) $row['stock_minimum'] ? 'warning-row' : '' ?>"><td><?= h($row['code']) ?></td><td><?= h($row['name']) ?></td><td><strong><?= h($row['stock_current'] . ' ' . $row['unit']) ?></strong></td><td><?= h($row['stock_minimum']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>

