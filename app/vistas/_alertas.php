<?php
$limite = date('Y-m-d', strtotime('+7 days')); $alertas = [];
foreach (filas('SELECT * FROM ld_fijos WHERE proxima<=? ORDER BY proxima', [$limite]) as $x)
    $alertas[] = [$x['proxima'] < hoy(), $x['nombre'] . ': ' . ($x['proxima'] < hoy() ? 'venció el ' : ($x['tipo'] === 'gasto' ? 'se paga el ' : 'se cobra el ')) . fecha_corta($x['proxima']), 'pendientes'];
foreach (filas(SQL_DEUDAS . ' WHERE d.vence<=? HAVING resta>0 ORDER BY d.vence', [$limite]) as $x)
    $alertas[] = [$x['vence'] < hoy(), $x['persona'] . ', ' . dinero($x['resta'], $x['moneda']) . ($x['sentido'] === 'cobrar' ? ' por cobrar' : ' por pagar') . ($x['vence'] < hoy() ? ', venció el ' : ', vence el ') . fecha_corta($x['vence']), 'pendientes'];
foreach (presupuestos(date('Y-m')) as $x) if ($x['gastado'] >= 0.8 * $x['limite'])
    $alertas[] = [$x['gastado'] > $x['limite'], $x['categoria'] . ($x['ambito'] ? ' (' . $x['ambito'] . ')' : '') . ': ' . round(100 * $x['gastado'] / $x['limite']) . '% del presupuesto del mes', 'presupuesto'];
?>
<?php if ($alertas): ?><ul class="alertas"><?php foreach ($alertas as $a): ?><li class="<?= $a[0] ? 'grave' : '' ?>"><a href="<?= e(url($a[2])) ?>"><?= e($a[1]) ?></a></li><?php endforeach ?></ul><?php endif ?>
