<?php
declare(strict_types=1);

function opciones(array $filas, $elegido, bool $moneda = false): string {
    if ($moneda && count($g = por_moneda($filas)) > 1) {
        $h = '';
        foreach ($g as $m => $x) $h .= '<optgroup label="En ' . MONEDAS[$m] . '">' . opciones($x['cuentas'], $elegido, true) . '</optgroup>';
        return $h;
    }
    $h = '';
    foreach ($filas as $f) {
        $h .= '<option value="' . e($f['id']) . '"' . (isset($f['moneda']) ? ' data-moneda="' . e($f['moneda']) . '"' : '') . (isset($f['tipo']) ? ' data-tipo="' . e($f['tipo']) . '"' : '')
            . ((string)$f['id'] === (string)$elegido ? ' selected' : '') . '>' . e($f['nombre']) . ($moneda && $f['moneda'] === 'USD' ? ' (USD)' : '') . '</option>';
    }
    return $h;
}
/** Conserva en la lista un elemento archivado si el registro que se edita lo usa. */
function con_actual(array $activas, array $todas, $id): array {
    if (!$id || in_array((string)$id, array_map('strval', array_column($activas, 'id')), true)) return $activas;
    foreach ($todas as $t) if ((string)$t['id'] === (string)$id) $activas[] = $t;
    return $activas;
}
function boton_accion(string $a, array $campos, string $texto, string $confirmar = '', string $clase = 'enlace'): string {
    $h = '<form method="post" class="en-linea" action="' . e(url(get('p') ?: 'hoy', ['a' => $a])) . '"' . ($confirmar ? ' data-confirmar="' . e($confirmar) . '"' : '') . '>' . csrf();
    foreach ($campos as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<button class="' . $clase . '">' . e($texto) . '</button></form>';
}
function medidor(float $gastado, float $limite): string {
    $r = $limite > 0 ? $gastado / $limite : 0;
    $clase = $r > 1 ? 'pasado' : ($r >= 0.8 ? 'cerca' : '');
    return '<div class="medidor ' . $clase . '"><span style="width:' . min(100, round($r * 100, 1)) . '%"></span></div>';
}
function navegar_mes(string $p, string $ym, array $x = []): string {
    $h = '<div class="navega"><a href="' . e(url($p, ['m' => sumar_meses($ym, -1)] + $x)) . '" aria-label="Mes anterior">‹</a><h1>' . mayus(mes_largo($ym)) . '</h1>';
    return $h . ($ym < date('Y-m') ? '<a href="' . e(url($p, ['m' => sumar_meses($ym, 1)] + $x)) . '" aria-label="Mes siguiente">›</a>' : '<span class="apagado" aria-hidden="true">›</span>') . '</div>';
}

function campo_tipo(string $t): string {
    $h = '<label>Tipo<select name="tipo">';
    foreach (TIPO_CUENTA as $k => $n) $h .= "<option value=\"$k\"" . ($k === $t ? ' selected' : '') . ">$n</option>";
    return $h . '</select></label>';
}
function campo_color(?string $propio, string $tipo): string {
    return '<div class="color"><label>Color<input type="color" name="color" value="' . e($propio ?? colores_tipo()[$tipo]) . '"></label><label class="marca-c"><input type="checkbox" name="color_tipo" value="1"' . ($propio ? '' : ' checked') . '> Usar el color de su tipo</label></div>';
}
/** Valor de todo junto, solo como referencia, si hay dinero en las dos monedas. */
function equivalente(array $cuentas): string {
    foreach ($cuentas as $c) if ($c['moneda'] === 'USD' && $c['saldo'] != 0)
        return 'Todo junto equivale a ' . dinero(total_bob($cuentas)) . ', con el dólar a Bs ' . rtrim(rtrim(number_format(tc_actual(), 4, ',', ''), '0'), ',');
    return '';
}

function formulario_movimiento(?array $m, string $fecha): string {
    $v = fn(string $k, $def) => $_SERVER['REQUEST_METHOD'] === 'POST' && in_array(get('a'), ['mov', 'mov_editar'], true) && isset($_POST[$k]) ? post($k) : (string)$def;
    $ult = $m ?? fila("SELECT cuenta_id, ambito_id FROM ld_movimientos WHERE tipo<>'traspaso' AND deuda_id IS NULL ORDER BY id DESC LIMIT 1") ?? [];
    if (!$m && (int)get('c')) $ult['cuenta_id'] = (int)get('c');
    $tipo = $v('tipo', $m['tipo'] ?? 'gasto');
    $fijo = $m && $m['deuda_id'];
    $cu = con_actual(cuentas(), $m ? cuentas(true) : [], $m['cuenta_id'] ?? null);
    $cu2 = con_actual(cuentas(), $m ? cuentas(true) : [], $m['destino_id'] ?? null);
    $ca = con_actual(categorias(), $m ? categorias(true) : [], $m['categoria_id'] ?? null);
    $am = con_actual(ambitos(), $m ? ambitos(true) : [], $m['ambito_id'] ?? null);
    $amb = $v('ambito_id', $ult['ambito_id'] ?? ($am[0]['id'] ?? ''));
    ob_start(); ?>
<form method="post" class="ficha" id="f-mov" action="<?= e($m ? url('editar', ['a' => 'mov_editar', 'id' => $m['id']]) : url('hoy', ['a' => 'mov', 'f' => $fecha])) ?>">
  <?= csrf() ?>
  <?php if ($m): ?><input type="hidden" name="id" value="<?= e($m['id']) ?>"><?php else: ?><input type="hidden" name="ficha" value="<?= ficha() ?>"><?php endif ?>
  <?php if ($fijo): ?><input type="hidden" name="tipo" value="<?= e($tipo) ?>">
    <p class="nota">Este movimiento pertenece a la cuenta pendiente con <?= e($m['persona']) ?>.</p>
  <?php else: ?>
  <fieldset class="tipos"><legend class="oculto">Tipo de movimiento</legend>
    <?php foreach (['gasto' => 'Gasto', 'ingreso' => 'Ingreso', 'traspaso' => 'Traspaso'] as $k => $t): ?>
    <label class="t-<?= $k ?>"><input type="radio" name="tipo" value="<?= $k ?>"<?= $k === $tipo ? ' checked' : '' ?>><span><?= $t ?></span></label>
    <?php endforeach ?>
  </fieldset>
  <?php endif ?>
  <label class="grande">Monto <output data-eco="monto"></output>
    <input name="monto" inputmode="decimal" autocomplete="off" required placeholder="0,00" value="<?= e($v('monto', para_campo($m['monto'] ?? ''))) ?>"<?= $m ? '' : ' autofocus' ?>></label>
  <label><span data-texto-cuenta>Cuenta</span>
    <select name="cuenta_id" required><?= opciones($cu, $v('cuenta_id', $ult['cuenta_id'] ?? ''), true) ?></select></label>
  <label data-solo="traspaso">Hacia
    <select name="destino_id"><?= opciones($cu2, $v('destino_id', $m['destino_id'] ?? ($cu2[1]['id'] ?? '')), true) ?></select></label>
  <label data-solo="cruce">Monto que llega <output data-eco="monto_destino"></output>
    <input name="monto_destino" inputmode="decimal" autocomplete="off" value="<?= e($v('monto_destino', para_campo($m['monto_destino'] ?? ''))) ?>"></label>
  <label data-solo="dolar">Tipo de cambio (Bs por dólar)
    <input name="tc" inputmode="decimal" autocomplete="off" value="<?= e($v('tc', str_replace('.', ',', (string)(float)($m && $m['tc'] > 1 ? $m['tc'] : tc_actual())))) ?>"></label>
  <?php if (!$m || $m['contabiliza']): ?>
  <label data-solo="resultado">Categoría
    <select name="categoria_id" data-categorias><?= opciones($ca, $v('categoria_id', $m['categoria_id'] ?? '')) ?></select></label>
  <?php endif ?>
  <fieldset class="chips" data-solo="resultado"><legend>Ámbito</legend>
    <?php foreach ($am as $a): ?><label><input type="radio" name="ambito_id" value="<?= e($a['id']) ?>"<?= (string)$a['id'] === (string)$amb ? ' checked' : '' ?>><span><?= e($a['nombre']) ?></span></label><?php endforeach ?>
  </fieldset>
  <label>Detalle <small>(opcional)</small><input name="detalle" maxlength="200" autocomplete="off" value="<?= e($v('detalle', $m['detalle'] ?? '')) ?>"></label>
  <label>Fecha<input type="date" name="fecha" required max="<?= hoy() ?>" value="<?= e($v('fecha', $m['fecha'] ?? $fecha)) ?>"></label>
  <button class="principal" <?= $m ? '' : 'data-guardar' ?>><?= $m ? 'Guardar cambios' : 'Guardar ' . e($tipo) ?></button>
</form>
<?php return ob_get_clean();
}

/** Tarjetas de cuentas, con un color por tipo y el tipo escrito. */
function tarjetas(array $cuentas): string {
    $h = '<ul class="tarjetas">';
    foreach ($cuentas as $c) $h .= '<li><a ' . estilo_color(color_cuenta($c)) . ' href="' . e(url('cuenta', ['id' => $c['id']])) . '"><small>' . TIPO_CUENTA[$c['tipo']] . '</small><span>' . e($c['nombre']) . '</span><b>' . dinero($c['saldo'], $c['moneda']) . '</b></a></li>';
    return $h . '</ul>';
}
function asiento(array $m, bool $fecha = false): string {
    $sub = $m['tipo'] === 'traspaso' ? $m['cuenta'] . ' a ' . $m['destino'] : $m['cuenta'] . ', ' . $m['ambito'];
    $titulo = $m['categoria'] ?? ($m['tipo'] === 'traspaso' ? 'Traspaso' : 'Préstamo');
    if ($fecha) $sub = fecha_corta($m['fecha']) . ', ' . $sub;
    $h = '<li class="a-' . $m['tipo'] . '"><a href="' . e(url('editar', ['id' => $m['id']])) . '"><span class="que"><b>' . e($titulo) . '</b>' . ($m['detalle'] !== '' ? '<i>' . e($m['detalle']) . '</i>' : '') . '<small>' . e($sub) . ($m['contabiliza'] ? '' : ', no suma al resultado') . '</small></span>';
    $h .= '<span class="cuanto">' . ($m['tipo'] === 'traspaso' ? dinero($m['monto'], $m['moneda']) : num($m['monto_bob']));
    if ($m['moneda'] === 'USD' && $m['tipo'] !== 'traspaso') $h .= '<small>' . dinero($m['monto'], 'USD') . '</small>';
    if ($m['tipo'] === 'traspaso' && $m['moneda'] !== $m['moneda_destino']) $h .= '<small>' . dinero($m['monto_destino'], $m['moneda_destino']) . '</small>';
    return $h . '</span></a></li>';
}
