<?php $m = fila(SQL_MOV . ' WHERE m.id=?', [(int)get('id')]);
if (!$m): ?><h1>Ese movimiento ya no existe</h1><p><a href="<?= e(url('registro')) ?>">Volver al registro</a></p><?php else: ?>
<h1>Editar movimiento</h1><div class="angosto"><?= formulario_movimiento($m, $m['fecha']) ?>
<p class="acciones"><a href="<?= e(url('hoy', ['f' => $m['fecha']])) ?>">Volver sin guardar</a>
<?= boton_accion('mov_borrar', ['id' => $m['id']], 'Eliminar movimiento', '¿Eliminar este movimiento? Los saldos se recalculan.', 'enlace peligro') ?></p></div><?php endif ?>
