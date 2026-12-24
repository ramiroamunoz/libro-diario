<?php $todas = cuentas(true); $cu = array_filter($todas, fn($c) => $c['activo']); $arch = array_filter($todas, fn($c) => !$c['activo']); ?>
<div class="medio"><?php if (get('nuevo') === '1'): ?><p class="aviso">La aplicación está lista. Entra a cada cuenta para escribir el saldo que tiene hoy, y agrega tus otros bancos y billeteras.</p><?php endif ?>
<h1>Cuentas</h1>
<?php foreach (por_moneda($cu) as $mo => $g): ?>
<section class="moneda"><h2>Cuentas en <?= MONEDAS[$mo] ?></h2><p class="total-g <?= $g['total'] < 0 ? 'neg' : '' ?>"><?= dinero($g['total'], $mo) ?></p>
<?php foreach (TIPOS_CUENTA as $t => $tit): $l = array_filter($g['cuentas'], fn($c) => $c['tipo'] === $t); if (!$l) continue; ?>
<h3 <?= estilo_color(colores_tipo()[$t]) ?>><span><?= $tit ?></span><span><?= dinero(array_sum(array_column($l, 'saldo')), $mo) ?></span></h3><ul class="cuentas"><?php foreach ($l as $c): ?>
<li><a href="<?= e(url('cuenta', ['id' => $c['id']])) ?>"><span><i class="muestra" <?= estilo_color(color_cuenta($c)) ?>></i><?= e($c['nombre']) ?></span><b class="<?= $c['saldo'] < 0 ? 'neg' : '' ?>"><?= dinero($c['saldo'], $mo) ?></b></a></li><?php endforeach ?></ul><?php endforeach ?></section><?php endforeach ?>
<?php if ($n = equivalente($cu)): ?><p class="nota" style="margin-top:2rem"><?= e($n) ?>. <a href="<?= e(url('ajustes')) ?>">Cambiar tipo de cambio</a></p><?php endif ?>
<details class="nuevo" style="margin-top:2rem"<?= $error ? ' open' : '' ?>><summary>Agregar una cuenta o billetera</summary><form method="post" class="ficha corta" action="<?= e(url('cuentas', ['a' => 'cuenta'])) ?>"><?= csrf() ?>
<label>Nombre<input name="nombre" required maxlength="60" placeholder="Banco y tipo de cuenta" value="<?= e(post('nombre')) ?>"></label><?= campo_tipo(post('tipo') ?: 'banco') . campo_color(null, 'banco') ?>
<label>Moneda<select name="moneda"><option value="BOB">Bolivianos</option><option value="USD"<?= post('moneda') === 'USD' ? ' selected' : '' ?>>Dólares</option></select></label><label>Saldo que tiene hoy<input name="saldo_inicial" autocomplete="off" placeholder="0,00" value="<?= e(post('saldo_inicial')) ?>"></label>
<button class="principal">Agregar cuenta</button><p class="nota ancho">No escribas números de cuenta ni claves: solo un nombre para reconocerla.</p></form></details>
<?php if ($arch): ?><details class="nuevo"><summary>Archivadas (<?= count($arch) ?>)</summary><ul class="cuentas"><?php foreach ($arch as $c): ?><li><a href="<?= e(url('cuenta', ['id' => $c['id']])) ?>"><span><i class="muestra" <?= estilo_color(color_cuenta($c)) ?>></i><?= e($c['nombre']) ?></span><b><?= dinero($c['saldo'], $c['moneda']) ?></b></a></li><?php endforeach ?></ul></details><?php endif ?></div>
