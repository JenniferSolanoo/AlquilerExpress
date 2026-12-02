<?php
declare(strict_types=1);
/*
 * AlquilerExpress | empleado
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Vista de acceso para cuentas de empleados.
 */

require_once __DIR__ . '/includes/comun.php';
$sesion = new SesionAdministrador();
$sesion->exigirPersonal();
if ($sesion->esAdministrador()) { header('Location: dashboard.php'); exit; }
header('Cache-Control: no-store');
$usuario = $sesion->datosAdministrador();
$registros = [];
$error = '';
try { $registros = (new ClienteApi())->personal('/operaciones-alquileres/', 'GET', $sesion->tokenPersonal()); }
catch (Throwable $e) { $error = $e->getMessage(); }
$pendientes = count(array_filter($registros, fn($a) => in_array($a['estado'] ?? '', ['confirmado','activo'], true)));
$activos = count(array_filter($registros, fn($a) => ($a['estado_visual'] ?? '') === 'en_curso'));
$atrasados = count(array_filter($registros, fn($a) => ($a['estado_visual'] ?? '') === 'atrasado'));
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Personal | AlquilerExpress</title><link rel="stylesheet" href="assets/alquileres.css"></head>
<body><header class="ae-top"><div class="ae-brand">Alquiler<span>Express</span> <small>· Empleados</small></div><nav><a class="actual" href="empleado.php">Inicio</a><a href="alquileres.php">Gestionar alquileres</a><form action="logout.php" method="post" class="inline"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><button class="nav-button">Cerrar sesión</button></form></nav></header>
<main class="ae-container"><div class="ae-heading"><div><span class="eyebrow">OPERACIONES DIARIAS</span><h1>Bienvenido, <?= escapar($usuario['nombre'] ?? 'Empleado') ?></h1><p>Gestión de entregas, devoluciones y eventos de alquiler. Las funciones administrativas están restringidas.</p></div><a class="btn primary" href="alquileres.php">Abrir gestor de alquileres</a></div>
<?php if ($error): ?><div class="alert error"><?= escapar($error) ?></div><?php endif; ?>
<section class="ae-stats"><article><span>Por entregar</span><strong><?= $pendientes ?></strong></article><article><span>En curso</span><strong><?= $activos ?></strong></article><article><span>Atrasados</span><strong><?= $atrasados ?></strong></article></section>
<section class="panel"><h2>Acciones permitidas</h2><p>Registrar entrega y devolución, documentar no presentados, revisar historial y registrar el pago de multas existentes. No podés crear empleados, alterar tarifas ni ingresar al panel administrativo.</p></section>
</main></body></html>
