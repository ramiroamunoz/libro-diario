<?php require __DIR__ . '/_filtro.php';
$tope = 500;
$movs = filas(SQL_MOV . " WHERE $donde ORDER BY m.fecha DESC, m.id DESC LIMIT $tope", $par);
$s = fila("SELECT COUNT(*) n, SUM(CASE WHEN tipo='ingreso' AND contabiliza=1 THEN monto_bob ELSE 0 END) i, SUM(CASE WHEN tipo='gasto' AND contabiliza=1 THEN monto_bob ELSE 0 END) g FROM ld_movimientos m WHERE $donde", $par);
$x = array_filter($_GET, fn($v, $k) => is_string($v) && in_array($k, ['desde', 'hasta', 'tipo', 'ambito', 'categoria', 'cuenta', 't'], true), ARRAY_FILTER_USE_BOTH); ?>
<h1>Registro</h1>
<form class="filtros" method="get"><input type="hidden" name="p" value="registro">
<label>Desde<input type="date" name="desde" value="<?= e($desde) ?>"></label><label>Hasta<input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
<label>Tipo<select name="tipo"><option value="">Todos</option><?php foreach (['gasto' => 'Gastos', 'ingreso' => 'Ingresos', 'traspaso' => 'Traspasos'] as $k => $t): ?><option value="<?= $k ?>"<?= get('tipo') === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select></label>
<label>Ámbito<select name="ambito"><option value="">Todos</option><?= opciones(ambitos(true), get('ambito')) ?></select></label>
<label>Categoría<select name="categoria"><option value="">Todas</option><?= opciones(categorias(true), get('categoria')) ?></select></label>
<label>Cuenta<select name="cuenta"><option value="">Todas</option><?= opciones(cuentas(true), get('cuenta'), true) ?></select></label>
<label>Detalle contiene<input name="t" value="<?= e($texto) ?>"></label>
<button class="principal">Filtrar</button></form>
<p class="cifras"><span>Entró <b class="c-ing"><?= dinero($s['i']) ?></b></span><span>Salió <b class="c-gas"><?= dinero($s['g']) ?></b></span><span>Resultado <b><?= dinero($s['i'] - $s['g']) ?></b></span>
<a href="<?= e(url('registro', $x + ['csv' => 1])) ?>">Descargar para Excel (CSV)</a></p>
<?php if (!$movs): ?><p class="vacio">No hay movimientos con estos filtros.</p><?php else: ?>
<div class="desliza"><table><thead><tr><th>Fecha</th><th>Categoría y detalle</th><th>Ámbito</th><th>Cuenta</th><th class="n">Entró (Bs)</th><th class="n">Salió (Bs)</th></tr></thead><tbody>
<?php foreach ($movs as $m): $tr = $m['tipo'] === 'traspaso'; ?><tr><td class="f"><?= fecha_corta($m['fecha']) ?></td>
<td><a href="<?= e(url('editar', ['id' => $m['id']])) ?>"><?= e($m['categoria'] ?? ($tr ? 'Traspaso' : 'Préstamo')) ?></a><?= $m['detalle'] !== '' ? '<small>' . e($m['detalle']) . '</small>' : '' ?></td>
<td><?= e($m['ambito'] ?? '') ?></td><td><?= e($m['cuenta']) . ($tr ? ' a ' . e($m['destino']) : '') ?></td>
<?php if ($tr): ?><td class="n tenue" colspan="2"><?= dinero($m['monto'], $m['moneda']) . ($m['moneda'] !== $m['moneda_destino'] ? ' por ' . dinero($m['monto_destino'], $m['moneda_destino']) : '') ?></td>
<?php else: $c = num($m['monto_bob']) . ($m['moneda'] === 'USD' ? '<small>' . dinero($m['monto'], 'USD') . '</small>' : '') . ($m['contabiliza'] ? '' : '<small>no suma</small>'); ?>
<td class="n c-ing"><?= $m['tipo'] === 'ingreso' ? $c : '' ?></td><td class="n c-gas"><?= $m['tipo'] === 'gasto' ? $c : '' ?></td><?php endif ?></tr><?php endforeach ?>
</tbody></table></div>
<?php if ($s['n'] > $tope): ?><p class="nota">Se muestran los <?= $tope ?> más recientes de <?= $s['n'] ?>. Los totales y la descarga incluyen todos.</p><?php endif; endif ?>
