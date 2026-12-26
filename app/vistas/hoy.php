<?php
$f = fecha_ok(get('f')) && get('f') <= hoy() ? get('f') : hoy();
$ym = substr($f, 0, 7); $fin = date('Y-m-t', strtotime($f));
$movs = filas(SQL_MOV . ' WHERE m.fecha=? ORDER BY m.id', [$f]);
$porDia = [];
foreach (filas("SELECT fecha, SUM(CASE WHEN tipo='ingreso' THEN monto_bob ELSE 0 END) i, SUM(CASE WHEN tipo='gasto' THEN monto_bob ELSE 0 END) g FROM ld_movimientos WHERE contabiliza=1 AND fecha BETWEEN ? AND ? GROUP BY fecha", ["$ym-01", $fin]) as $d) $porDia[$d['fecha']] = $d;
$max = 0.01; foreach ($porDia as $d) $max = max($max, (float)$d['i'], (float)$d['g']);
$lados = ['ingreso' => [], 'gasto' => [], 'traspaso' => []]; $tot = ['ingreso' => 0.0, 'gasto' => 0.0];
foreach ($movs as $m) { $lados[$m['tipo']][] = $m; if ($m['tipo'] !== 'traspaso' && $m['contabiliza']) $tot[$m['tipo']] += (float)$m['monto_bob']; }
?>
<div class="navega"><a href="<?= e(url('hoy', ['f' => date('Y-m-d', strtotime("$f -1 day"))])) ?>" aria-label="Día anterior">‹</a>
<h1><?= mayus(fecha_larga($f)) ?></h1>
<?php if ($f < hoy()): ?><a href="<?= e(url('hoy', ['f' => date('Y-m-d', strtotime("$f +1 day"))])) ?>" aria-label="Día siguiente">›</a><a class="volver" href="<?= e(url('hoy')) ?>">Ir a hoy</a><?php else: ?><span class="apagado" aria-hidden="true">›</span><?php endif ?></div>
<div class="tira" aria-label="Días de <?= mes_largo($ym) ?>">
<?php for ($n = 1; $n <= (int)date('t', strtotime($f)); $n++): $dd = $ym . '-' . str_pad((string)$n, 2, '0', STR_PAD_LEFT); $d = $porDia[$dd] ?? ['i' => 0, 'g' => 0];
$alto = fn($x) => $x > 0 ? max(2, round(34 * $x / $max)) : 0; $t = $dd > hoy() ? 'span' : 'a'; ?>
<<?= $t ?><?= $t === 'a' ? ' href="' . e(url('hoy', ['f' => $dd])) . '" title="' . e(fecha_corta($dd) . ': entró ' . dinero($d['i']) . ', salió ' . dinero($d['g'])) . '"' : '' ?><?= $dd === $f ? ' aria-current="date"' : '' ?>><small><?= mb_substr(DIAS[(int)date('w', strtotime($dd))], 0, 3) ?></small><span class="ent"><i style="height:<?= $alto($d['i']) ?>px"></i></span><em><?= $n ?></em><span class="sal"><i style="height:<?= $alto($d['g']) ?>px"></i></span></<?= $t ?>>
<?php endfor ?></div>
<div class="dia">
<section class="anotar" aria-label="Anotar movimiento"><?= formulario_movimiento(null, $f) ?></section>
<div class="hoja">
<?php require __DIR__ . '/_alertas.php' ?>
<div class="libro">
<?php foreach (['ingreso' => 'Entró', 'gasto' => 'Salió'] as $k => $t): ?><section class="<?= $k ?>"><h2><?= $t ?></h2>
<?php if ($lados[$k]): ?><ul><?php foreach ($lados[$k] as $m) echo asiento($m) ?></ul><?php else: ?><p class="vacio"><?= $k === 'gasto' ? 'Sin gastos este día.' : 'Sin ingresos este día.' ?></p><?php endif ?>
<p class="total"><span>Total</span><b><?= dinero($tot[$k]) ?></b></p></section><?php endforeach ?></div>
<?php if ($lados['traspaso']): ?><section class="trasp"><h2>Traspasos entre cuentas</h2><ul><?php foreach ($lados['traspaso'] as $m) echo asiento($m) ?></ul></section><?php endif ?>
</div></div>
