<?php
declare(strict_types=1);

/** Convierte un pago hecho desde una cuenta a la moneda de la deuda. */
function aplicado(float $monto, string $de, string $a, float $tc): float {
    if ($de === $a) return $monto;
    return round($a === 'USD' ? $monto / $tc : $monto * $tc, 2);
}

function guardar_movimiento(?array $previo): string {
    $tipo = $previo && $previo['deuda_id'] ? $previo['tipo'] : post('tipo');
    if (!in_array($tipo, ['gasto', 'ingreso', 'traspaso'], true)) throw new Aviso('Elige si es gasto, ingreso o traspaso.');
    $c = existe('cuentas', post('cuenta_id'), 'una cuenta');
    $d = ['fecha' => leer_fecha(post('fecha')), 'tipo' => $tipo, 'monto' => leer_monto(post('monto')), 'tc' => 1, 'monto_bob' => 0,
        'contabiliza' => $previo && $previo['deuda_id'] ? (int)$previo['contabiliza'] : 1, 'cuenta_id' => $c['id'], 'destino_id' => null, 'monto_destino' => null,
        'categoria_id' => null, 'ambito_id' => null, 'detalle' => leer_texto(post('detalle'), 200, false, 'Detalle'),
        'deuda_id' => $previo['deuda_id'] ?? null, 'monto_deuda' => null];
    if ($tipo === 'traspaso') {
        $x = existe('cuentas', post('destino_id'), 'la cuenta de destino');
        if ($x['id'] === $c['id']) throw new Aviso('Elige dos cuentas distintas para el traspaso.');
        $d['destino_id'] = $x['id'];
        $d['monto_destino'] = $x['moneda'] === $c['moneda'] ? $d['monto'] : leer_monto(post('monto_destino'));
    } else {
        if ($c['moneda'] === 'USD') $d['tc'] = leer_tc(post('tc'));
        $d['monto_bob'] = round($d['monto'] * $d['tc'], 2);
        $d['ambito_id'] = existe('ambitos', post('ambito_id'), 'un ámbito')['id'];
        if ($d['contabiliza']) {
            $k = existe('categorias', post('categoria_id'), 'una categoría');
            if ($k['tipo'] !== $tipo) throw new Aviso("Elige una categoría de $tipo.");
            $d['categoria_id'] = $k['id'];
        }
    }
    if ($previo) {
        en_transaccion(function () use (&$d, $previo, $c) {
            if ($previo['deuda_id'] && $previo['monto_deuda'] !== null) {
                fila('SELECT id FROM ld_deudas WHERE id=? FOR UPDATE', [$previo['deuda_id']]);
                $de = fila(SQL_DEUDAS . ' WHERE d.id=?', [$previo['deuda_id']]);
                $tc = $c['moneda'] === 'USD' ? (float)$d['tc'] : ($previo['moneda'] === 'BOB' && $de['moneda'] === 'USD' && $previo['monto_deuda'] > 0 ? $previo['monto'] / $previo['monto_deuda'] : tc_actual());
                $d['monto_deuda'] = tope_deuda(aplicado($d['monto'], $c['moneda'], $de['moneda'], $tc), $de['resta'] + $previo['monto_deuda'], $de['moneda'], $c['moneda']);
            }
            q('UPDATE ld_movimientos SET ' . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', array_merge(array_values($d), [$previo['id']]));
        });
    } else insertar_movimiento($d, leer_ficha());
    return $d['fecha'];
}
function tope_deuda(float $aplica, float $resta, string $moneda, string $moneda_cuenta): float {
    $margen = $moneda === $moneda_cuenta ? 0 : 0.05; // redondeo del cambio
    if ($aplica > $resta + $margen + 0.001) throw new Aviso('El monto supera lo que falta: ' . dinero($resta, $moneda) . '.');
    if ($aplica <= 0) throw new Aviso('El monto es demasiado pequeño para esta deuda.');
    return min($aplica, $resta);
}
/** La ficha única evita duplicados si el formulario se envía dos veces. */
function insertar_movimiento(array $d, string $ficha): void {
    $d['ficha'] = $ficha;
    try {
        q('INSERT INTO ld_movimientos (' . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
    } catch (PDOException $e) { if (!es_duplicado($e)) throw $e; }
}
function movimiento_simple(string $tipo, float $monto, array $cuenta, string $fecha, int $ambito, ?int $categoria, string $detalle, array $extra = []): array {
    $tc = $cuenta['moneda'] === 'USD' ? tc_actual() : 1;
    return $extra + ['fecha' => $fecha, 'tipo' => $tipo, 'monto' => $monto, 'tc' => $tc, 'monto_bob' => round($monto * $tc, 2), 'contabiliza' => 1,
        'cuenta_id' => $cuenta['id'], 'categoria_id' => $categoria, 'ambito_id' => $ambito, 'detalle' => mb_substr($detalle, 0, 200)];
}
function categoria_de(string $tipo): array {
    $k = existe('categorias', post('categoria_id'), 'una categoría');
    if ($k['tipo'] !== $tipo) throw new Aviso("Elige una categoría de $tipo.");
    return $k;
}
function fila_o_aviso(string $tabla): array {
    $f = fila("SELECT * FROM ld_$tabla WHERE id=?", [(int)post('id')]);
    if (!$f) throw new Aviso('Ese registro ya no existe.');
    return $f;
}

function accion(string $a): void {
    switch ($a) {
        case 'mov':
            $f = guardar_movimiento(null);
            ir('hoy', ['f' => $f, 'ok' => 'guardado']);
        case 'mov_editar':
            $previo = fila(SQL_MOV . ' WHERE m.id=?', [(int)post('id')]);
            if (!$previo) throw new Aviso('Ese movimiento ya no existe.');
            $f = guardar_movimiento($previo);
            ir('hoy', ['f' => $f, 'ok' => 'cambiado']);
        case 'mov_borrar':
            $m = fila_o_aviso('movimientos');
            q('DELETE FROM ld_movimientos WHERE id=?', [$m['id']]);
            ir('hoy', ['f' => $m['fecha'], 'ok' => 'borrado']);

        case 'deuda':
            $sentido = post('sentido') === 'pagar' ? 'pagar' : 'cobrar';
            $moneda = post('moneda') === 'USD' ? 'USD' : 'BOB';
            $monto = leer_monto(post('monto'));
            $prestamo = post('prestamo') === '1' ? 1 : 0;
            $amb = existe('ambitos', post('ambito_id'), 'un ámbito');
            $persona = leer_texto(post('persona'), 100, true, 'Persona o empresa');
            $fecha = leer_fecha(post('fecha'));
            $vence = post('vence') === '' ? null : leer_fecha(post('vence'), true);
            $cuenta = $prestamo && post('cuenta_id') !== '' ? existe('cuentas', post('cuenta_id'), 'una cuenta') : null;
            if ($cuenta && $cuenta['moneda'] !== $moneda) throw new Aviso('La cuenta del préstamo debe tener la misma moneda que la deuda.');
            $concepto = leer_texto(post('concepto'), 200, false, 'Concepto');
            $ficha = leer_ficha();
            try {
                en_transaccion(function () use ($sentido, $persona, $concepto, $monto, $moneda, $prestamo, $amb, $fecha, $vence, $ficha, $cuenta) {
                    q('INSERT INTO ld_deudas (sentido,persona,concepto,monto,moneda,prestamo,ambito_id,fecha,vence,ficha) VALUES (?,?,?,?,?,?,?,?,?,?)',
                        [$sentido, $persona, $concepto, $monto, $moneda, $prestamo, $amb['id'], $fecha, $vence, $ficha]);
                    $id = (int)db()->lastInsertId();
                    if ($cuenta) insertar_movimiento(movimiento_simple($sentido === 'cobrar' ? 'gasto' : 'ingreso', $monto, $cuenta, $fecha, (int)$amb['id'], null,
                        ($sentido === 'cobrar' ? 'Préstamo a ' : 'Préstamo de ') . $persona, ['contabiliza' => 0, 'deuda_id' => $id]), ficha());
                });
            } catch (PDOException $e) { if (!es_duplicado($e)) throw $e; }
            ir('pendientes', ['ok' => 'guardado']);
        case 'deuda_pago':
            $ficha = leer_ficha();
            en_transaccion(function () use ($ficha) {
                fila('SELECT id FROM ld_deudas WHERE id=? FOR UPDATE', [(int)post('id')]);
                if (valor('SELECT id FROM ld_movimientos WHERE ficha=?', [$ficha])) return;
                $d = fila(SQL_DEUDAS . ' WHERE d.id=?', [(int)post('id')]);
                if (!$d) throw new Aviso('Esa deuda ya no existe.');
                $tipo = $d['sentido'] === 'cobrar' ? 'ingreso' : 'gasto';
                $c = existe('cuentas', post('cuenta_id'), 'una cuenta');
                $k = $d['prestamo'] ? null : (int)categoria_de($tipo)['id'];
                $monto = leer_monto(post('monto'));
                $ap = tope_deuda(aplicado($monto, $c['moneda'], $d['moneda'], tc_actual()), (float)$d['resta'], $d['moneda'], $c['moneda']);
                $det = ($tipo === 'ingreso' ? 'Cobro a ' : 'Pago a ') . $d['persona'] . ($d['concepto'] !== '' ? ': ' . $d['concepto'] : '');
                insertar_movimiento(movimiento_simple($tipo, $monto, $c, leer_fecha(post('fecha')), (int)$d['ambito_id'], $k, $det,
                    ['contabiliza' => $d['prestamo'] ? 0 : 1, 'deuda_id' => $d['id'], 'monto_deuda' => $ap]), $ficha);
            });
            ir('pendientes', ['ok' => 'guardado']);
        case 'deuda_borrar':
            q('DELETE FROM ld_deudas WHERE id=?', [fila_o_aviso('deudas')['id']]);
            ir('pendientes', ['ok' => 'borrado']);

        case 'fijo':
            $tipo = post('tipo') === 'ingreso' ? 'ingreso' : 'gasto';
            $k = categoria_de($tipo);
            $prox = leer_fecha(post('proxima'), true);
            $cada = (int)post('cada_meses');
            if (!in_array($cada, [1, 2, 3, 6, 12], true)) throw new Aviso('Elige cada cuánto se repite.');
            q('INSERT INTO ld_fijos (nombre,tipo,monto,cuenta_id,categoria_id,ambito_id,cada_meses,dia,proxima) VALUES (?,?,?,?,?,?,?,?,?)',
                [leer_texto(post('nombre'), 100, true, 'Nombre'), $tipo, leer_monto(post('monto')), existe('cuentas', post('cuenta_id'), 'una cuenta')['id'], $k['id'],
                 existe('ambitos', post('ambito_id'), 'un ámbito')['id'], $cada, (int)substr($prox, 8, 2), $prox]);
            ir('pendientes', ['ok' => 'guardado']);
        case 'fijo_registrar':
        case 'fijo_omitir':
            $ficha = $a === 'fijo_registrar' ? leer_ficha() : '';
            en_transaccion(function () use ($a, $ficha) {
                $f = fila('SELECT * FROM ld_fijos WHERE id=? FOR UPDATE', [(int)post('id')]);
                if (!$f) throw new Aviso('Ese pago fijo ya no existe.');
                if ($f['proxima'] !== post('proxima')) return; // ya se procesó en otro envío
                if ($a === 'fijo_registrar') {
                    $c = existe('cuentas', post('cuenta_id'), 'una cuenta');
                    insertar_movimiento(movimiento_simple($f['tipo'], leer_monto(post('monto')), $c, leer_fecha(post('fecha')), (int)$f['ambito_id'], (int)$f['categoria_id'], $f['nombre']), $ficha);
                }
                q('UPDATE ld_fijos SET proxima=? WHERE id=?', [siguiente_fecha($f['proxima'], (int)$f['dia'], (int)$f['cada_meses']), $f['id']]);
            });
            ir('pendientes', ['ok' => $a === 'fijo_registrar' ? 'guardado' : 'omitido']);
        case 'fijo_borrar':
            q('DELETE FROM ld_fijos WHERE id=?', [fila_o_aviso('fijos')['id']]);
            ir('pendientes', ['ok' => 'borrado']);

        case 'presupuesto':
            $amb = post('ambito_id') === '0' ? 0 : (int)existe('ambitos', post('ambito_id'), 'un ámbito')['id'];
            q('INSERT INTO ld_presupuestos (categoria_id,ambito_id,limite) VALUES (?,?,?) ON DUPLICATE KEY UPDATE limite=VALUES(limite)', [categoria_de('gasto')['id'], $amb, leer_monto(post('limite'))]);
            ir('presupuesto', ['ok' => 'guardado']);
        case 'presupuesto_borrar':
            q('DELETE FROM ld_presupuestos WHERE id=?', [fila_o_aviso('presupuestos')['id']]);
            ir('presupuesto', ['ok' => 'borrado']);

        case 'tc':
            q("UPDATE ld_ajustes SET valor=? WHERE clave='tc'", [(string)leer_tc(post('tc'))]);
            ir('ajustes', ['ok' => 'guardado']);
        case 'colores':
            if (post('original') === '1') q("DELETE FROM ld_ajustes WHERE clave LIKE 'color\\_%'");
            else en_transaccion(function () {
                foreach (COLORES_TIPO as $t => $x) q('INSERT INTO ld_ajustes (clave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)', ["color_$t", leer_color(post("color_$t"))]);
            });
            header('Location: ' . url('ajustes', ['ok' => 'guardado']) . '#colores', true, 303); exit;
        case 'cuenta': case 'categoria': case 'ambito':
            $tabla = $a . 's';
            $id = (int)post('id');
            $d = ['nombre' => leer_texto(post('nombre'), 60, true, 'Nombre')];
            if ($a === 'cuenta') $d['tipo'] = isset(TIPOS_CUENTA[post('tipo')]) ? post('tipo') : 'otra';
            if ($a === 'cuenta') $d['color'] = post('color_tipo') === '1' || post('color') === '' ? null : leer_color(post('color'));
            if ($a === 'cuenta') $d['saldo_inicial'] = leer_monto(post('saldo_inicial') === '' ? '0' : post('saldo_inicial'), true);
            try {
                if ($id) {
                    $d['activo'] = post('activo') === '1' ? 1 : 0;
                    if ($a === 'cuenta' && !$d['activo']) foreach (cuentas(true) as $c)
                        if ((int)$c['id'] === $id && abs($c['saldo'] - $c['saldo_inicial'] + $d['saldo_inicial']) > 0.004) throw new Aviso('Esta cuenta todavía tiene saldo. Traspásalo a otra antes de archivarla, para que el total no cambie.');
                    q("UPDATE ld_$tabla SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', array_merge(array_values($d), [$id]));
                } else {
                    if ($a === 'cuenta') $d['moneda'] = post('moneda') === 'USD' ? 'USD' : 'BOB';
                    if ($a === 'categoria') $d['tipo'] = post('tipo') === 'ingreso' ? 'ingreso' : 'gasto';
                    q("INSERT INTO ld_$tabla (" . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
                }
            } catch (PDOException $e) { if (es_duplicado($e)) throw new Aviso('Ya existe otro registro con ese nombre.'); throw $e; }
            if ($a === 'cuenta') $id ? ir('cuenta', ['id' => $id, 'ok' => 'cambiado']) : ir('cuentas', ['ok' => 'guardado']);
            header('Location: ' . url('ajustes', ['ok' => 'guardado']) . "#$tabla", true, 303); exit;
        case 'categoria_borrar':
            $k = fila_o_aviso('categorias');
            if (in_array((int)$k['id'], categorias_usadas(), true)) throw new Aviso('Esa categoría ya tiene registros. Desmarca «En uso» para dejar de verla.');
            q('DELETE FROM ld_categorias WHERE id=?', [$k['id']]);
            header('Location: ' . url('ajustes', ['ok' => 'borrado']) . '#categorias', true, 303); exit;
        case 'clave':
            $u = fila('SELECT * FROM ld_usuarios WHERE id=?', [sesion()['usuario_id']]);
            if (!password_verify(post('actual'), $u['clave'])) throw new Aviso('La contraseña actual no coincide.');
            if (mb_strlen(post('nueva')) < 10) throw new Aviso('La contraseña nueva debe tener al menos 10 caracteres.');
            q('UPDATE ld_usuarios SET clave=? WHERE id=?', [password_hash(post('nueva'), PASSWORD_DEFAULT), $u['id']]);
            q('DELETE FROM ld_sesiones WHERE usuario_id=? AND token<>?', [$u['id'], sesion()['token']]);
            ir('ajustes', ['ok' => 'guardado']);
        case 'respaldo': respaldo(); exit;
        case 'salir':
            q('DELETE FROM ld_sesiones WHERE token=?', [sesion()['token']]);
            galleta('', 1);
            header('Location: index.php', true, 303); exit;
    }
    throw new Aviso('Acción desconocida.');
}

/** Descarga los datos (sin usuario ni contraseña) para restaurarlos con phpMyAdmin. */
function respaldo(): void {
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="respaldo-libro-diario-' . date('Y-m-d') . '.sql"');
    $tablas = ['ajustes', 'ambitos', 'cuentas', 'categorias', 'deudas', 'fijos', 'presupuestos', 'movimientos'];
    echo "-- Libro diario, respaldo del " . date('d/m/Y H:i') . "\n-- Al importarlo se reemplazan todos los datos actuales.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSTART TRANSACTION;\n";
    foreach ($tablas as $t) {
        echo "DELETE FROM ld_$t;\n";
        foreach (q("SELECT * FROM ld_$t") as $f) {
            echo "INSERT INTO ld_$t (" . implode(',', array_keys($f)) . ') VALUES (' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : db()->quote((string)$v), $f)) . ");\n";
        }
    }
    echo "COMMIT;\nSET FOREIGN_KEY_CHECKS=1;\n";
}
