<?php $ym = leer_mes(get('m')); $ps = presupuestos($ym); echo navegar_mes('presupuesto', $ym); ?>
<?php if (!$ps): ?><p class="vacio">Aún no hay límites. Elige una categoría y cuánto quieres gastar como máximo al mes.</p><?php else: ?>
<ul class="lista"><?php foreach ($ps as $x): $r = $x['limite'] - $x['gastado']; ?><li><div class="renglon"><b><?= e($x['categoria']) ?></b> <span class="tenue"><?= e($x['ambito'] ?? 'Todos los ámbitos') ?></span>
<span class="derecha"><?= num($x['gastado']) ?> de <?= dinero($x['limite']) ?></span></div><?= medidor((float)$x['gastado'], (float)$x['limite']) ?>
<div class="renglon tenue"><span class="<?= $r < 0 ? 'c-gas' : '' ?>"><?= $r < 0 ? 'Excedido en ' . dinero(-$r) : 'Quedan ' . dinero($r) ?></span><span class="derecha"><?= boton_accion('presupuesto_borrar', ['id' => $x['id']], 'Quitar', '¿Quitar este límite?') ?></span></div></li><?php endforeach ?></ul><?php endif ?>
<section class="angosto"><h2>Fijar un límite mensual</h2><form method="post" class="ficha" action="<?= e(url('presupuesto', ['a' => 'presupuesto'])) ?>"><?= csrf() ?>
<label>Categoría<select name="categoria_id"><?= opciones(array_filter(categorias(), fn($c) => $c['tipo'] === 'gasto'), '') ?></select></label>
<label>Ámbito<select name="ambito_id"><option value="0">Todos los ámbitos</option><?= opciones(ambitos(), '') ?></select></label>
<label>Límite en bolivianos <output data-eco="limite"></output><input name="limite" inputmode="decimal" required autocomplete="off"></label>
<button class="principal">Guardar límite</button><p class="nota">El límite rige para todos los meses. Si ya existe uno igual, se reemplaza.</p></form></section>
