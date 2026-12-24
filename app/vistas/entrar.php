<?php
$malo = null; $archivo = dirname(__DIR__, 2) . '/restablecer.txt';
$codigo = is_file($archivo) ? trim((string)file_get_contents($archivo)) : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM ld_intentos WHERE momento<?', [time() - 900]);
    if (valor('SELECT COUNT(*) FROM ld_intentos WHERE ip=?', [$ip]) >= 8) $malo = 'Demasiados intentos. Espera 15 minutos.';
    elseif (post('codigo') !== '') {
        if (mb_strlen($codigo) >= 8 && hash_equals($codigo, trim(post('codigo')))) {
            if (mb_strlen(post('nueva')) < 10) $malo = 'La contraseña debe tener al menos 10 caracteres.';
            else {
                $u = fila('SELECT * FROM ld_usuarios ORDER BY id LIMIT 1');
                q('UPDATE ld_usuarios SET clave=? WHERE id=?', [password_hash(post('nueva'), PASSWORD_DEFAULT), $u['id']]);
                q('DELETE FROM ld_sesiones');
                @unlink($archivo); abrir_sesion((int)$u['id']); ir('resumen');
            }
        } else { q('INSERT INTO ld_intentos (ip,momento) VALUES (?,?)', [$ip, time()]); $malo = 'El código no coincide con el del archivo.'; }
    } elseif (post('usuario') !== '') {
        $u = fila('SELECT * FROM ld_usuarios WHERE usuario=?', [post('usuario')]);
        if (password_verify(post('clave'), $u['clave'] ?? '$2y$10$usesomesillystringforeuOZ1p1rjJ7Zk8GQ6r7vY0hPq6nQ5eW6') && $u) { q('DELETE FROM ld_intentos WHERE ip=?', [$ip]); abrir_sesion((int)$u['id']); ir('resumen'); }
        q('INSERT INTO ld_intentos (ip,momento) VALUES (?,?)', [$ip, time()]);
        $malo = 'El usuario o la contraseña no son correctos.';
    } else $malo = 'Tu sesión terminó. Entra de nuevo.';
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Entrar, Libro diario</title><meta name="robots" content="noindex">
<link rel="manifest" href="manifest.webmanifest"><link rel="icon" href="estatico/icono-192.png"><link rel="apple-touch-icon" href="estatico/icono-192.png"><link rel="stylesheet" href="estatico/estilo.css?v=5"></head>
<body class="puerta"><main><h1>Libro diario</h1>
<?php if ($malo): ?><p class="aviso mal" role="alert"><?= e($malo) ?></p><?php endif ?>
<form method="post" action="index.php" class="ficha">
<label>Usuario<input name="usuario" required autocomplete="username" autocapitalize="none"></label>
<label>Contraseña<input type="password" name="clave" required autocomplete="current-password"></label>
<button class="principal">Entrar</button></form>
<?php if (mb_strlen($codigo) >= 8): ?><h2>Restablecer contraseña</h2><form method="post" action="index.php" class="ficha">
<label>Código escrito en restablecer.txt<input name="codigo" required autocomplete="off"></label>
<label>Contraseña nueva<input type="password" name="nueva" minlength="10" required autocomplete="new-password"></label>
<button class="principal">Cambiar contraseña</button></form><?php endif ?>
</main></body></html>
