<?php
declare(strict_types=1);
require __DIR__ . '/app/nucleo.php';
cabeceras();
$conf = __DIR__ . '/app/config.php';
if (is_file($conf)) { header('Location: index.php'); exit; }
$error = null; $manual = null;
if (PHP_VERSION_ID < 70400 || !extension_loaded('pdo_mysql') || !extension_loaded('mbstring')) $error = 'Se necesita PHP 7.4 o superior con pdo_mysql y mbstring. Cámbialo en cPanel, «MultiPHP Manager».';
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $c = ['host' => leer_texto(post('host'), 100, true, 'Servidor'), 'base' => leer_texto(post('base'), 64, true, 'Base de datos'), 'usuario' => leer_texto(post('dbu'), 80, true, 'Usuario de la base'), 'clave' => post('dbc')];
        $us = leer_texto(post('usuario'), 60, true, 'Tu usuario'); $tc = leer_tc(post('tc'));
        if (mb_strlen(post('clave')) < 10) throw new Aviso('Tu contraseña debe tener al menos 10 caracteres.');
        if (preg_match('/[;=\s]/', $c['host'] . $c['base'])) throw new Aviso('Revisa el servidor y el nombre de la base de datos.');
        try { $pdo = conectar($c); } catch (PDOException $x) { throw new Aviso('No se pudo conectar. Revisa el nombre de la base, el usuario y la contraseña, y que el usuario tenga todos los privilegios sobre la base.'); }
        foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/app/esquema.sql')))) as $s) $pdo->exec(rtrim($s, ';'));
        $h = password_hash(post('clave'), PASSWORD_DEFAULT);
        $pdo->beginTransaction();
        if ($id = $pdo->query('SELECT id FROM ld_usuarios LIMIT 1')->fetchColumn()) $pdo->prepare('UPDATE ld_usuarios SET usuario=?, clave=? WHERE id=?')->execute([$us, $h, $id]);
        else $pdo->prepare('INSERT INTO ld_usuarios (usuario,clave) VALUES (?,?)')->execute([$us, $h]);
        if (!$pdo->query('SELECT COUNT(*) FROM ld_ajustes')->fetchColumn()) {
            $pdo->prepare("INSERT INTO ld_ajustes VALUES ('tc',?),('version','3')")->execute([(string)$tc]);
            $s = $pdo->prepare('INSERT INTO ld_ambitos (nombre) VALUES (?)'); foreach (['Personal y hogar', 'Trabajo', 'Negocio'] as $n) $s->execute([$n]);
            $s = $pdo->prepare('INSERT INTO ld_cuentas (nombre,moneda,tipo) VALUES (?,?,?)'); foreach ([['Efectivo', 'BOB', 'efectivo'], ['Banco', 'BOB', 'banco'], ['Billetera QR', 'BOB', 'billetera'], ['Tarjeta de crédito', 'BOB', 'tarjeta'], ['Efectivo en dólares', 'USD', 'efectivo']] as $n) $s->execute($n);
            $s = $pdo->prepare('INSERT INTO ld_categorias (tipo,nombre) VALUES (?,?)');
            foreach (['gasto' => ['Alimentación', 'Alquiler', 'Educación', 'Equipos y software', 'Honorarios y personal', 'Impuestos', 'Ocio', 'Otros gastos', 'Publicidad', 'Salud', 'Servicios básicos', 'Transporte y combustible', 'Vivienda'],
                'ingreso' => ['Alquileres', 'Honorarios', 'Otros ingresos', 'Sueldo', 'Ventas']] as $t => $l) foreach ($l as $n) $s->execute([$t, $n]);
        }
        $pdo->commit();
        $php = "<?php\nreturn " . var_export($c, true) . ";\n";
        if (@file_put_contents($conf, $php, LOCK_EX) === false) $manual = $php;
        else { @chmod($conf, 0600); abrir_sesion((int)valor('SELECT id FROM ld_usuarios LIMIT 1')); ir('cuentas', ['nuevo' => 1]); }
    } catch (Aviso $x) { $error = $x->getMessage(); }
}
$v = fn($k, $d = '') => e(isset($_POST[$k]) ? post($k) : $d);
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalar Libro diario</title><meta name="robots" content="noindex"><link rel="stylesheet" href="estatico/estilo.css?v=5"></head>
<body class="puerta"><main><h1>Instalar Libro diario</h1>
<?php if ($error): ?><p class="aviso mal" role="alert"><?= e($error) ?></p><?php endif ?>
<?php if ($manual): ?><p>La carpeta no permite escribir el archivo de configuración. Con el Administrador de archivos de cPanel crea <b>app/config.php</b>, pega este contenido y abre index.php.</p><textarea readonly rows="8"><?= e($manual) ?></textarea>
<?php else: ?><form method="post" class="ficha"><h2>Base de datos</h2>
<label>Nombre de la base<input name="base" required value="<?= $v('base') ?>" autocapitalize="none"></label><label>Usuario de la base<input name="dbu" required value="<?= $v('dbu') ?>" autocapitalize="none"></label>
<label>Contraseña de la base<input type="password" name="dbc" required autocomplete="off"></label><label>Servidor<input name="host" required value="<?= $v('host', 'localhost') ?>"></label>
<h2>Tu acceso</h2><label>Tu usuario<input name="usuario" required value="<?= $v('usuario') ?>" autocomplete="username" autocapitalize="none"></label><label>Tu contraseña (mínimo 10 caracteres)<input type="password" name="clave" required minlength="10" autocomplete="new-password"></label>
<label>Tipo de cambio (Bs por dólar)<input name="tc" inputmode="decimal" required value="<?= $v('tc') ?>"></label>
<button class="principal">Instalar</button></form><?php endif ?></main></body></html>
