<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($paginas[$p]) ?>, Libro diario</title><meta name="theme-color" content="#3C4753"><meta name="robots" content="noindex">
<link rel="manifest" href="manifest.webmanifest"><link rel="icon" href="estatico/icono-192.png"><link rel="apple-touch-icon" href="estatico/icono-192.png">
<link rel="stylesheet" href="estatico/estilo.css?v=5"><script src="estatico/app.js?v=3" defer></script></head>
<body><header class="barra"><a class="marca" href="index.php">Libro diario</a>
<nav aria-label="Secciones"><?php foreach ($paginas as $k => $t): if (in_array($k, ['editar', 'ajustes', 'cuenta'], true)) continue; ?><a href="<?= e(url($k)) ?>"<?= $k === $p || ($k === 'cuentas' && $p === 'cuenta') ? ' aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach ?></nav>
<a class="aj solo-movil" href="<?= e(url('presupuesto')) ?>"<?= $p === 'presupuesto' ? ' aria-current="page"' : '' ?>>Presupuesto</a><a class="aj" href="<?= e(url('ajustes')) ?>"<?= $p === 'ajustes' ? ' aria-current="page"' : '' ?>>Ajustes</a></header>
<main class="p-<?= $p ?>">
<?php $avisos = ['guardado' => 'Guardado.', 'cambiado' => 'Cambios guardados.', 'borrado' => 'Eliminado.', 'omitido' => 'Se omitió esta vez. La próxima fecha ya está actualizada.'];
if ($error): ?><p class="aviso mal" role="alert"><?= e($error) ?></p><?php elseif (isset($avisos[get('ok')])): ?><p class="aviso" role="status"><?= $avisos[get('ok')] ?></p><?php endif ?>
<?= $contenido ?>
</main></body></html>
