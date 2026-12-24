<?php
declare(strict_types=1);
require __DIR__ . '/app/nucleo.php';
if (!is_file(__DIR__ . '/app/config.php')) { header('Location: instalar.php'); exit; }
require __DIR__ . '/app/acciones.php';
require __DIR__ . '/app/piezas.php';
cabeceras();
migrar();

if (!sesion()) { require __DIR__ . '/app/vistas/entrar.php'; exit; }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals(sesion()['csrf'], post('csrf'))) throw new Aviso('La página estuvo abierta mucho tiempo. Vuelve a intentarlo.');
        accion(get('a'));
    } catch (Aviso $x) { $error = $x->getMessage(); }
}
$paginas = ['resumen' => 'Inicio', 'hoy' => 'Hoy', 'cuentas' => 'Cuentas', 'registro' => 'Registro', 'presupuesto' => 'Presupuesto', 'pendientes' => 'Pendientes', 'ajustes' => 'Ajustes', 'editar' => 'Editar movimiento', 'cuenta' => 'Cuenta'];
$p = isset($paginas[get('p')]) ? get('p') : 'resumen';
if ($p === 'registro' && get('csv') === '1') { require __DIR__ . '/app/vistas/csv.php'; exit; }
ob_start();
require __DIR__ . "/app/vistas/$p.php";
$contenido = ob_get_clean();
require __DIR__ . '/app/vistas/marco.php';
