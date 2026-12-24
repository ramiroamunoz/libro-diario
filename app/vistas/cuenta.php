<?php $c = null; foreach (cuentas(true) as $x) if ((int)$x['id'] === (int)get('id')) $c = $x;
if (!$c): ?><h1>Esa cuenta no existe</h1><p><a href="<?= e(url('cuentas')) ?>">Ver tus cuentas</a></p><?php else:
$ym = leer_mes(get('m')); $ini = "$ym-01"; $fin = date('Y-m-t', strtotime($ini)); $id = $c['id'];
$previo = $c['saldo_inicial'] + valor("SELECT COALESCE(SUM(CASE WHEN destino_id=? THEN monto_destino WHEN tipo='ingreso' THEN monto ELSE -monto END),0) FROM ld_movimientos WHERE (cuenta_id=? OR destino_id=?) AND fecha<?", [$id, $id, $id, $ini]);
$movs = filas(SQL_MOV . ' WHERE (m.cuenta_id=? OR m.destino_id=?) AND m.fecha BETWEEN ? AND ? ORDER BY m.fecha, m.id', [$id, $id, $ini, $fin]);
$s = $previo; $entra = $sale = 0.0;
foreach ($movs as $k => $m) { $d = $m['destino_id'] == $id ? (float)$m['monto_destino'] : ($m['tipo'] === 'ingreso' ? (float)$m['monto'] : -(float)$m['monto']); $s += $d; $d > 0 ? $entra += $d : $sale -= $d; $movs[$k]['delta'] = $d; $movs[$k]['queda'] = $s; } ?>
<div class="medio"><p style="margin:0 0 .75rem"><a href="<?= e(url('cuentas')) ?>">Todas las cuentas</a></p>
<p class="etiqueta" <?= estilo_color(color_cuenta($c)) ?>><?= TIPO_CUENTA[$c['tipo']] ?></p><h1 style="margin-bottom:.25rem"><?= e($c['nombre']) ?></h1><p class="total-g <?= $c['saldo'] < 0 ? 'neg' : '' ?>"><?= dinero($c['saldo'], $c['moneda']) ?></p>
<?php if ($c['activo']): ?><p><a href="<?= e(url('hoy', ['c' => $id])) ?>">Anotar un movimiento en esta cuenta</a></p><?php else: ?><p class="nota">Archivada: no aparece al anotar ni en el total.</p><?php endif ?>
<section style="margin-top:2rem"><?= str_replace(['<h1>', '</h1>'], ['<h2>', '</h2>'], navegar_mes('cuenta', $ym, ['id' => $id])) ?>
<p class="cifras"><span>Entró <b class="c-ing"><?= dinero($entra, $c['moneda']) ?></b></span><span>Salió <b class="c-gas"><?= dinero($sale, $c['moneda']) ?></b></span></p>
<table><thead><tr><th>Fecha</th><th>Movimiento</th><th class="n">Monto</th><th class="n">Saldo</th></tr></thead><tbody>
<?php foreach (array_reverse($movs) as $m): $t = $m['categoria'] ?? ($m['tipo'] === 'traspaso' ? ($m['destino_id'] == $id ? 'Traspaso desde ' . $m['cuenta'] : 'Traspaso a ' . $m['destino']) : 'Préstamo'); ?>
<tr><td class="f"><?= date('d/m', strtotime($m['fecha'])) ?></td><td><a href="<?= e(url('editar', ['id' => $m['id']])) ?>"><?= e($t) ?></a><?= $m['detalle'] !== '' ? '<small>' . e($m['detalle']) . '</small>' : '' ?></td><td class="n <?= $m['delta'] > 0 ? 'c-ing' : 'c-gas' ?>"><?= ($m['delta'] > 0 ? '+' : '') . num($m['delta']) ?></td><td class="n"><?= num($m['queda']) ?></td></tr><?php endforeach ?>
<tr class="tenue"><td></td><td>Saldo al empezar el mes</td><td></td><td class="n"><?= num($previo) ?></td></tr></tbody></table></section>
<details class="nuevo" style="margin-top:2rem"<?= $error ? ' open' : '' ?>><summary>Editar cuenta, color y saldo inicial</summary><form method="post" class="ficha corta" action="<?= e(url('cuenta', ['id' => $id, 'a' => 'cuenta'])) ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
<label>Nombre<input name="nombre" required maxlength="60" value="<?= e($c['nombre']) ?>"></label><?= campo_tipo($c['tipo']) . campo_color($c['color'], $c['tipo']) ?><label>Saldo inicial<input name="saldo_inicial" value="<?= para_campo($c['saldo_inicial']) ?>"></label>
<label class="marca-c ancho"><input type="checkbox" name="activo" value="1"<?= $c['activo'] ? ' checked' : '' ?>> En uso</label><button class="principal">Guardar cambios</button>
<p class="nota ancho">El saldo inicial es lo que había antes de tu primer movimiento anotado. Una deuda de tarjeta se escribe en negativo.</p></form></details></div><?php endif ?>
