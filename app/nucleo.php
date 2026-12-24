<?php
declare(strict_types=1);
date_default_timezone_set('America/La_Paz');
ini_set('display_errors', '0');
mb_internal_encoding('UTF-8');

/** Error previsto, con un mensaje apto para mostrar en pantalla. */
class Aviso extends Exception {}

set_exception_handler(function (Throwable $e) {
    $ref = bin2hex(random_bytes(4));
    error_log("[libro-diario $ref] " . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level()) ob_end_clean();
    if (!headers_sent()) http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><p style="font:16px sans-serif;margin:3em">'
       . 'La operación no se completó. Vuelve a intentarlo; si se repite, busca la referencia <b>' . $ref
       . '</b> en el registro de errores (error_log) de cPanel.</p>';
});

function cabeceras(): void {
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
}

/* ---------- Base de datos ---------- */
function conectar(array $c): PDO {
    $pdo = new PDO("mysql:host={$c['host']};dbname={$c['base']};charset=utf8mb4", $c['usuario'], $c['clave'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE'");
    return $pdo;
}
function db(): PDO {
    static $pdo = null;
    if (!$pdo) $pdo = conectar(require __DIR__ . '/config.php');
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function filas(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function fila(string $sql, array $p = []): ?array { $f = q($sql, $p)->fetch(); return $f ?: null; }
function valor(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }
function en_transaccion(callable $f) {
    db()->beginTransaction();
    try { $r = $f(); db()->commit(); return $r; }
    catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
function es_duplicado(PDOException $e): bool { return ($e->errorInfo[1] ?? 0) == 1062; }

/** Actualiza la estructura de una instalación anterior sin tocar los datos. */
function migrar(): void {
    $version = (int)valor("SELECT valor FROM ld_ajustes WHERE clave='version'");
    if ($version >= 3) return;
    foreach (['tipo' => "ENUM('banco','billetera','efectivo','tarjeta','otra') NOT NULL DEFAULT 'banco' AFTER nombre", 'color' => 'CHAR(7) NULL AFTER tipo'] as $col => $def) {
        if (valor("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='ld_cuentas' AND column_name=?", [$col])) continue;
        try { db()->exec("ALTER TABLE ld_cuentas ADD COLUMN $col $def"); }
        catch (PDOException $e) { if (($e->errorInfo[1] ?? 0) != 1060) throw $e; } // otra visita la agregó a la vez
    }
    if ($version < 2) foreach (['efectivo' => 'Efectivo%', 'billetera' => 'Billetera%', 'tarjeta' => 'Tarjeta%'] as $t => $n) q("UPDATE ld_cuentas SET tipo=? WHERE tipo='banco' AND nombre LIKE ?", [$t, $n]);
    q("INSERT INTO ld_ajustes (clave,valor) VALUES ('version','3') ON DUPLICATE KEY UPDATE valor='3'");
}

/* ---------- Texto, montos y fechas ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function num($n, int $dec = 2): string {
    $n = round((float)$n, $dec); if ($n == 0) $n = 0.0;
    return ($n < 0 ? "\u{2212}" : '') . number_format(abs($n), $dec, ',', '.');
}
function dinero($n, string $moneda = 'BOB'): string {
    $n = round((float)$n, 2);
    return ($n < 0 ? "\u{2212}" : '') . ($moneda === 'USD' ? 'USD ' : 'Bs ') . num(abs($n));
}
function para_campo($n): string { return $n === null || $n === '' ? '' : number_format((float)$n, 2, ',', ''); }

/** Interpreta 1500 | 1.500 | 1.500,50 | 1,500.50 | 1500.5. Tres cifras tras un separador son miles. */
function leer_monto($t, bool $negativo = false): float {
    $t = preg_replace('/[\s\x{00A0}]|Bs\.?|USD|\$/u', '', (string)$t);
    $signo = 1;
    if ($negativo && preg_match('/^[-\x{2212}]/u', $t)) { $signo = -1; $t = preg_replace('/^[-\x{2212}]/u', '', $t); }
    if (!preg_match('/^\d[\d.,]*$/', $t)) throw new Aviso('Escribe un monto válido, por ejemplo 1500 o 85,50.');
    $p = max((int)strrpos($t, '.'), (int)strrpos($t, ','));
    if ($p > 0) {
        $dec = substr($t, $p + 1);
        $t = strlen($dec) <= 2 ? preg_replace('/\D/', '', substr($t, 0, $p)) . '.' . $dec : preg_replace('/\D/', '', $t);
    }
    $n = $signo * round((float)$t, 2);
    if (abs($n) > 99999999999) throw new Aviso('El monto es demasiado grande.');
    if (!$negativo && $n <= 0) throw new Aviso('El monto debe ser mayor que cero.');
    return $n;
}
function leer_tc($t): float {
    $n = (float)str_replace(',', '.', trim((string)$t));
    if ($n < 1 || $n > 1000) throw new Aviso('Escribe el tipo de cambio en bolivianos por dólar.');
    return round($n, 4);
}
function fecha_ok($f): bool {
    if (!is_string($f) || !preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $f, $m)) return false;
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && (int)$m[1] >= 2000 && (int)$m[1] < 2100;
}
function leer_fecha($f, bool $futura = false): string {
    if (!fecha_ok($f)) throw new Aviso('La fecha no es válida.');
    if (!$futura && $f > hoy()) throw new Aviso('La fecha no puede ser futura. Para pagos que vienen, usa Pendientes.');
    return $f;
}
function hoy(): string { return date('Y-m-d'); }
const MESES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
function mes_largo(string $ym): string { return MESES[(int)substr($ym, 5, 2)] . ' de ' . substr($ym, 0, 4); }
function fecha_larga(string $f): string {
    $t = strtotime($f);
    return DIAS[(int)date('w', $t)] . ' ' . date('j', $t) . ' de ' . MESES[(int)date('n', $t)] . (date('Y', $t) !== date('Y') ? ' de ' . date('Y', $t) : '');
}
function fecha_corta(string $f): string { return date('d/m/Y', strtotime($f)); }
function mayus(string $s): string { return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1); }
function leer_mes($m): string { return is_string($m) && fecha_ok($m . '-01') ? $m : date('Y-m'); }
function sumar_meses(string $ym, int $n): string { return date('Y-m', strtotime("$ym-01 " . ($n >= 0 ? '+' : '') . "$n months")); }
function siguiente_fecha(string $f, int $dia, int $meses): string {
    $ym = sumar_meses(substr($f, 0, 7), $meses);
    return $ym . '-' . str_pad((string)min($dia, (int)date('t', strtotime("$ym-01"))), 2, '0', STR_PAD_LEFT);
}
function leer_texto($t, int $max, bool $obligatorio, string $campo): string {
    $t = trim(preg_replace('/\s+/u', ' ', is_string($t) ? $t : ''));
    if ($obligatorio && $t === '') throw new Aviso("Completa el campo «{$campo}».");
    if (mb_strlen($t) > $max) throw new Aviso("El campo «{$campo}» admite hasta $max caracteres.");
    return $t;
}
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? $v : ''; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? $v : ''; }
function url(string $p, array $x = []): string { return 'index.php?' . http_build_query(['p' => $p] + $x); }
function ir(string $p, array $x = []): void { header('Location: ' . url($p, $x), true, 303); exit; }
function ficha(): string { return bin2hex(random_bytes(16)); }
function leer_ficha(): string {
    if (!preg_match('/^[0-9a-f]{32}$/', post('ficha'))) throw new Aviso('Recarga la página y vuelve a intentarlo.');
    return post('ficha');
}

/* ---------- Ajustes y catálogos ---------- */
function tc_actual(): float { return (float)valor("SELECT valor FROM ld_ajustes WHERE clave='tc'"); }
function ambitos(bool $todos = false): array { return filas('SELECT * FROM ld_ambitos' . ($todos ? '' : ' WHERE activo=1') . ' ORDER BY activo DESC, id'); }
function categorias(bool $todas = false): array { return filas('SELECT * FROM ld_categorias' . ($todas ? '' : ' WHERE activo=1') . ' ORDER BY activo DESC, tipo, nombre'); }
function cuentas(bool $todas = false): array {
    return filas("SELECT c.*, c.saldo_inicial
        + COALESCE((SELECT SUM(CASE WHEN m.tipo='ingreso' THEN m.monto ELSE -m.monto END) FROM ld_movimientos m WHERE m.cuenta_id=c.id),0)
        + COALESCE((SELECT SUM(m.monto_destino) FROM ld_movimientos m WHERE m.destino_id=c.id),0) AS saldo
        FROM ld_cuentas c" . ($todas ? '' : ' WHERE c.activo=1') . ' ORDER BY c.activo DESC, c.moneda, c.tipo, c.id');
}
function total_bob(array $cuentas): float {
    $tc = tc_actual(); $t = 0.0;
    foreach ($cuentas as $c) $t += $c['saldo'] * ($c['moneda'] === 'USD' ? $tc : 1);
    return $t;
}
const MONEDAS = ['BOB' => 'bolivianos', 'USD' => 'dólares'];
/** Agrupa las cuentas por moneda: nunca se suman importes de monedas distintas. */
function por_moneda(array $cuentas): array {
    $g = [];
    foreach (MONEDAS as $m => $n) {
        $l = array_values(array_filter($cuentas, fn($c) => $c['moneda'] === $m));
        if ($l) $g[$m] = ['cuentas' => $l, 'total' => array_sum(array_column($l, 'saldo'))];
    }
    return $g;
}
function existe(string $tabla, $id, string $nombre): array {
    $f = fila("SELECT * FROM ld_$tabla WHERE id=?", [(int)$id]);
    if (!$f) throw new Aviso("Elige $nombre.");
    return $f;
}
const TIPOS_CUENTA = ['banco' => 'Bancos', 'billetera' => 'Billeteras móviles', 'efectivo' => 'Efectivo', 'tarjeta' => 'Tarjetas', 'otra' => 'Otras'];
const TIPO_CUENTA = ['banco' => 'Banco', 'billetera' => 'Billetera móvil', 'efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'otra' => 'Otra'];
/** Colores originales de cada tipo de cuenta. Se cambian en Ajustes. */
const COLORES_TIPO = ['banco' => '#1D6670', 'billetera' => '#6A3D85', 'efectivo' => '#6B614F', 'tarjeta' => '#3C4753', 'otra' => '#5A6573'];
function colores_tipo(): array {
    static $c = null;
    if ($c === null) {
        $c = COLORES_TIPO;
        foreach (filas("SELECT clave, valor FROM ld_ajustes WHERE clave LIKE 'color\\_%'") as $f) if (isset($c[substr($f['clave'], 6)])) $c[substr($f['clave'], 6)] = $f['valor'];
    }
    return $c;
}
function color_cuenta(array $c): string { return $c['color'] ?? colores_tipo()[$c['tipo']]; }
function leer_color(string $v): string {
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $v)) throw new Aviso('Elige un color válido.');
    return strtoupper($v);
}
/** Fondo y letra: blanca u oscura, la que mejor se lea sobre el color elegido. */
function estilo_color(string $hex): string {
    $l = 0.0;
    foreach ([[1, 0.2126], [3, 0.7152], [5, 0.0722]] as [$p, $peso]) { $v = hexdec(substr($hex, $p, 2)) / 255; $l += $peso * ($v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4); }
    return 'style="--k:' . e($hex) . ';--kt:' . (1.05 / ($l + 0.05) >= ($l + 0.05) / 0.06 ? '#FFFFFF' : '#14191F') . '"';
}
const SQL_DEUDAS = 'SELECT d.*, a.nombre AS ambito, d.monto - COALESCE((SELECT SUM(m.monto_deuda) FROM ld_movimientos m WHERE m.deuda_id=d.id),0) AS resta
    FROM ld_deudas d JOIN ld_ambitos a ON a.id=d.ambito_id';
const SQL_MOV = 'SELECT m.*, c.nombre AS cuenta, c.moneda, x.nombre AS destino, x.moneda AS moneda_destino, k.nombre AS categoria, a.nombre AS ambito, d.persona
    FROM ld_movimientos m JOIN ld_cuentas c ON c.id=m.cuenta_id LEFT JOIN ld_cuentas x ON x.id=m.destino_id
    LEFT JOIN ld_categorias k ON k.id=m.categoria_id LEFT JOIN ld_ambitos a ON a.id=m.ambito_id LEFT JOIN ld_deudas d ON d.id=m.deuda_id';

/** Categorías que ya aparecen en algún movimiento, pago fijo o presupuesto. */
function categorias_usadas(): array {
    return array_map('intval', array_column(filas('SELECT categoria_id id FROM ld_movimientos WHERE categoria_id IS NOT NULL UNION SELECT categoria_id FROM ld_fijos UNION SELECT categoria_id FROM ld_presupuestos'), 'id'));
}

function presupuestos(string $ym): array {
    return filas("SELECT p.*, k.nombre AS categoria, a.nombre AS ambito, COALESCE((SELECT SUM(m.monto_bob) FROM ld_movimientos m
          WHERE m.tipo='gasto' AND m.contabiliza=1 AND m.categoria_id=p.categoria_id AND (p.ambito_id=0 OR m.ambito_id=p.ambito_id)
          AND m.fecha BETWEEN ? AND ?),0) AS gastado
        FROM ld_presupuestos p JOIN ld_categorias k ON k.id=p.categoria_id LEFT JOIN ld_ambitos a ON a.id=p.ambito_id
        ORDER BY k.nombre, p.ambito_id", ["$ym-01", date('Y-m-t', strtotime("$ym-01"))]);
}

/* ---------- Sesión ---------- */
const COOKIE = 'libro_diario';
const DURACION = 30 * 86400;
function es_https(): bool { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }
function galleta(string $v, int $vence): void {
    setcookie(COOKIE, $v, ['expires' => $vence, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/', 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Lax']);
}
function abrir_sesion(int $usuario): void {
    $t = bin2hex(random_bytes(32));
    q('DELETE FROM ld_sesiones WHERE vence<?', [time()]);
    q('INSERT INTO ld_sesiones VALUES (?,?,?,?)', [hash('sha256', $t), $usuario, bin2hex(random_bytes(32)), time() + DURACION]);
    galleta($t, time() + DURACION);
}
function sesion(): ?array {
    static $s = false;
    if ($s === false) {
        $t = $_COOKIE[COOKIE] ?? '';
        $s = is_string($t) && $t !== '' ? fila('SELECT s.*, u.usuario FROM ld_sesiones s JOIN ld_usuarios u ON u.id=s.usuario_id WHERE s.token=? AND s.vence>?', [hash('sha256', $t), time()]) : null;
        if ($s && $s['vence'] < time() + DURACION - 86400) {
            q('UPDATE ld_sesiones SET vence=? WHERE token=?', [time() + DURACION, $s['token']]);
            galleta($t, time() + DURACION);
        }
    }
    return $s;
}
function csrf(): string { return '<input type="hidden" name="csrf" value="' . e(sesion()['csrf']) . '">'; }
