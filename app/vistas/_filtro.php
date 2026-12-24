<?php
$desde = fecha_ok(get('desde')) ? get('desde') : date('Y-m-01');
$hasta = fecha_ok(get('hasta')) ? get('hasta') : hoy();
$donde = 'm.fecha BETWEEN ? AND ?'; $par = [$desde, $hasta];
if (in_array(get('tipo'), ['gasto', 'ingreso', 'traspaso'], true)) { $donde .= ' AND m.tipo=?'; $par[] = get('tipo'); }
if ((int)get('ambito')) { $donde .= ' AND m.ambito_id=?'; $par[] = (int)get('ambito'); }
if ((int)get('categoria')) { $donde .= ' AND m.categoria_id=?'; $par[] = (int)get('categoria'); }
if ((int)get('cuenta')) { $donde .= ' AND (m.cuenta_id=? OR m.destino_id=?)'; $par[] = (int)get('cuenta'); $par[] = (int)get('cuenta'); }
$texto = mb_substr(trim(get('t')), 0, 100);
if ($texto !== '') { $donde .= ' AND m.detalle LIKE ?'; $par[] = '%' . addcslashes($texto, '%_\\') . '%'; }
