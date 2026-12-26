<?php require __DIR__ . '/_filtro.php';
header('Content-Type: text/csv; charset=utf-8');
$mesEntero = substr($desde, 8) === '01' && $hasta === date('Y-m-t', strtotime($desde));
header('Content-Disposition: attachment; filename="movimientos-' . ($mesEntero ? substr($desde, 0, 7) : "$desde-a-$hasta") . '.csv"');
$o = fopen('php://output', 'w'); fwrite($o, "\u{FEFF}");
$txt = fn($t) => preg_match('/^[=+\-@\t]/', (string)$t) ? "'" . $t : (string)$t; // evita que Excel lo lea como fórmula
$n = fn($v) => $v === null ? '' : number_format((float)$v, 2, ',', '');
fputcsv($o, ['Fecha', 'Tipo', 'Categoría', 'Detalle', 'Ámbito', 'Cuenta', 'Cuenta destino', 'Moneda', 'Monto', 'Tipo de cambio', 'Monto en Bs', 'Monto destino', 'Suma al resultado'], ';', '"', '');
foreach (q(SQL_MOV . " WHERE $donde ORDER BY m.fecha, m.id", $par) as $m)
    fputcsv($o, [fecha_corta($m['fecha']), $m['tipo'], $txt($m['categoria']), $txt($m['detalle']), $txt($m['ambito']), $txt($m['cuenta']), $txt($m['destino']), $m['moneda'], $n($m['monto']), number_format((float)$m['tc'], 4, ',', ''), $m['tipo'] === 'traspaso' ? '' : $n($m['monto_bob']), $n($m['monto_destino']), $m['tipo'] !== 'traspaso' && $m['contabiliza'] ? 'sí' : 'no'], ';', '"', '');
