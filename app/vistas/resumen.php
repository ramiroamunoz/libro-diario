<?php
$ym = leer_mes(get('m')); $amb = (int)get('ambito'); $ini = "$ym-01"; $fin = date('Y-m-t', strtotime($ini));
$fa = $amb ? ' AND m.ambito_id=' . $amb : ''; $xa = $amb ? ['ambito' => $amb] : [];
$S = "SUM(CASE WHEN m.tipo='ingreso' THEN m.monto_bob ELSE 0 END) i, SUM(CASE WHEN m.tipo='gasto' THEN m.monto_bob ELSE 0 END) g";
$t = fila("SELECT COALESCE(SUM(CASE WHEN m.tipo='ingreso' THEN m.monto_bob ELSE 0 END),0) i, COALESCE(SUM(CASE WHEN m.tipo='gasto' THEN m.monto_bob ELSE 0 END),0) g FROM ld_movimientos m WHERE m.contabiliza=1 AND m.fecha BETWEEN ? AND ?$fa", [$ini, $fin]);
$porA = filas("SELECT a.id, a.nombre, $S FROM ld_movimientos m JOIN ld_ambitos a ON a.id=m.ambito_id WHERE m.contabiliza=1 AND m.fecha BETWEEN ? AND ? GROUP BY a.id, a.nombre ORDER BY a.id", [$ini, $fin]);
$porC = filas("SELECT k.id, k.nombre, k.tipo, SUM(m.monto_bob) s FROM ld_movimientos m JOIN ld_categorias k ON k.id=m.categoria_id WHERE m.contabiliza=1 AND m.fecha BETWEEN ? AND ?$fa GROUP BY k.id, k.nombre, k.tipo ORDER BY s DESC", [$ini, $fin]);
$prim = sumar_meses($ym, -11); $serie = [];
for ($n = 0; $n < 12; $n++) $serie[sumar_meses($prim, $n)] = ['i' => 0.0, 'g' => 0.0];
foreach (filas("SELECT DATE_FORMAT(m.fecha,'%Y-%m') ym, $S FROM ld_movimientos m WHERE m.contabiliza=1 AND m.fecha BETWEEN ? AND ?$fa GROUP BY ym", ["$prim-01", $fin]) as $r) $serie[$r['ym']] = $r;
$max = 0.01; foreach ($serie as $r) $max = max($max, (float)$r['i'], (float)$r['g']);
$cu = cuentas(); $ult = filas(SQL_MOV . ' ORDER BY m.fecha DESC, m.id DESC LIMIT 6');
$deu = []; foreach (filas(SQL_DEUDAS . ' HAVING resta>0') as $d) $deu[$d['sentido']][$d['moneda']] = ($deu[$d['sentido']][$d['moneda']] ?? 0) + $d['resta']; ?>
<div class="cabeza"><h1>Tu dinero</h1><a class="principal anotar-ya" href="<?= e(url('hoy')) ?>">Anotar movimiento</a></div>
<div class="saldos"><?php foreach (por_moneda($cu) as $mo => $g): ?><section class="moneda"><h2>En <?= MONEDAS[$mo] ?></h2><p class="total-g <?= $g['total'] < 0 ? 'neg' : '' ?>"><?= dinero($g['total'], $mo) ?></p><?= tarjetas($g['cuentas']) ?></section><?php endforeach ?>
<?php if ($n = equivalente($cu)): ?><p class="nota"><?= e($n) ?></p><?php endif ?></div>
<?php require __DIR__ . '/_alertas.php' ?>
<div class="dos inicio"><section><h2>Últimos movimientos</h2><?php if (!$ult): ?><p class="vacio">Todavía no anotaste nada.</p><?php else: ?><ul class="ultimos"><?php foreach ($ult as $m) echo asiento($m, true) ?></ul><p><a href="<?= e(url('registro')) ?>">Ver todo el registro</a></p><?php endif ?></section>
<section><h2>Por cobrar y por pagar</h2><?php if (!$deu): ?><p class="vacio">No tienes cuentas pendientes con nadie.</p><?php else: ?><dl class="par"><?php foreach (['cobrar' => 'Te deben', 'pagar' => 'Debes'] as $k => $nom) foreach ($deu[$k] ?? [] as $mo => $v): ?><div><dt><?= $nom ?></dt><dd class="<?= $k === 'pagar' ? 'c-gas' : 'c-ing' ?>"><?= dinero($v, $mo) ?></dd></div><?php endforeach ?></dl><p><a href="<?= e(url('pendientes')) ?>">Ver pendientes</a></p><?php endif ?></section></div>
<div id="mes"><?= str_replace(['<h1>', '</h1>', '" aria-label'], ['<h2>', '</h2>', '#mes" aria-label'], navegar_mes('resumen', $ym, $xa)) ?><a class="secundario baja" href="<?= e(url('registro', ['csv' => 1, 'desde' => $ini, 'hasta' => $fin] + $xa)) ?>">Descargar CSV del mes</a></div>
<nav class="chips-nav" aria-label="Ámbito"><a href="<?= e(url('resumen', ['m' => $ym])) ?>#mes"<?= $amb ? '' : ' aria-current="true"' ?>>Todo</a><?php foreach (ambitos(true) as $a): ?><a href="<?= e(url('resumen', ['m' => $ym, 'ambito' => $a['id']])) ?>#mes"<?= $amb === (int)$a['id'] ? ' aria-current="true"' : '' ?>><?= e($a['nombre']) ?></a><?php endforeach ?></nav>
<dl class="resultado"><div><dt>Ingresos</dt><dd class="c-ing"><?= dinero($t['i']) ?></dd></div><div><dt>Gastos</dt><dd class="c-gas"><?= dinero($t['g']) ?></dd></div><div class="final"><dt>Resultado</dt><dd><?= dinero($t['i'] - $t['g']) ?></dd></div></dl>
<div class="dos">
<?php if (!$amb): ?><section><h2>Por ámbito</h2><?php if (!$porA): ?><p class="vacio">Sin movimientos este mes.</p><?php else: ?><div class="desliza"><table><thead><tr><th>Ámbito</th><th class="n">Ingresos</th><th class="n">Gastos</th><th class="n">Resultado</th></tr></thead><tbody>
<?php foreach ($porA as $a): ?><tr><td><a href="<?= e(url('resumen', ['m' => $ym, 'ambito' => $a['id']])) ?>#mes"><?= e($a['nombre']) ?></a></td><td class="n"><?= num($a['i']) ?></td><td class="n"><?= num($a['g']) ?></td><td class="n"><b><?= num($a['i'] - $a['g']) ?></b></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section><?php endif ?>
<?php foreach (['gasto' => 'En qué se fue', 'ingreso' => 'De dónde vino'] as $k => $tit): $l = array_filter($porC, fn($c) => $c['tipo'] === $k); $tt = (float)($k === 'gasto' ? $t['g'] : $t['i']); $mx = $l ? (float)reset($l)['s'] : 1; ?>
<section><h2><?= $tit ?></h2><?php if (!$l): ?><p class="vacio">Nada anotado este mes.</p><?php else: ?><ul class="barras <?= $k ?>"><?php foreach ($l as $c): ?>
<li><a href="<?= e(url('registro', ['desde' => $ini, 'hasta' => $fin, 'categoria' => $c['id']] + $xa)) ?>"><span><?= e($c['nombre']) ?></span><b><?= num($c['s']) ?> <small><?= round(100 * $c['s'] / $tt) ?>%</small></b><i style="width:<?= round(100 * $c['s'] / $mx, 1) ?>%"></i></a></li><?php endforeach ?></ul><?php endif ?></section><?php endforeach ?>
</div>
<section><h2>Últimos doce meses</h2><p class="leyenda"><span class="ing">Ingresos</span><span class="gas">Gastos</span></p>
<div class="meses"><?php foreach ($serie as $k => $r): ?><a href="<?= e(url('resumen', ['m' => $k] + $xa)) ?>#mes"<?= $k === $ym ? ' aria-current="true"' : '' ?> title="<?= e(mayus(mes_largo($k)) . ': ingresos ' . dinero($r['i']) . ', gastos ' . dinero($r['g'])) ?>"><span class="col"><i class="ing" style="height:<?= round(130 * $r['i'] / $max, 1) ?>px"></i><i class="gas" style="height:<?= round(130 * $r['g'] / $max, 1) ?>px"></i></span><em><?= mb_substr(MESES[(int)substr($k, 5)], 0, 3) ?></em><small><?= num(($r['i'] - $r['g']), 0) ?></small></a><?php endforeach ?></div>
<p class="nota">La cifra bajo cada mes es el resultado en bolivianos. Los traspasos y los préstamos no se cuentan como ingreso ni gasto.</p></section>
