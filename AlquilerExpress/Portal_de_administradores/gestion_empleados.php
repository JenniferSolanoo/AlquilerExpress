<?php
declare(strict_types=1);
/*
 * AlquilerExpress | gestion_empleados
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Pantalla de administración de empleados.
 */

require_once __DIR__ . '/includes/comun.php';
$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store');
$api = new ClienteApi();
$token = $sesion->tokenPersonal();
$error = '';
$mensaje = (string)($_SESSION['msg_empleados'] ?? '');
unset($_SESSION['msg_empleados']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$sesion->csrfValido((string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Formulario vencido');
        $accion = (string)($_POST['accion'] ?? '');
        if ($accion === 'crear') {
            $api->personal('/gestion-empleados/', 'POST', $token, [
                'nombre' => trim((string)($_POST['nombre'] ?? '')),
                'correo' => trim((string)($_POST['correo'] ?? '')),
                'password' => (string)($_POST['password'] ?? ''),
            ]);
            $mensaje = 'Empleado creado. Ya puede iniciar sesión.';
        } elseif ($accion === 'editar') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) throw new RuntimeException('Empleado inválido');
            $datos = ['nombre' => trim((string)($_POST['nombre'] ?? '')),
                      'correo' => trim((string)($_POST['correo'] ?? '')),
                      'activo' => (($_POST['activo'] ?? '') === '1')];
            if (!empty($_POST['password'])) $datos['password'] = (string)$_POST['password'];
            $api->personal('/gestion-empleados/' . $id, 'PATCH', $token, $datos);
            $mensaje = 'Empleado actualizado.';
        } else throw new RuntimeException('Acción inválida');
        $_SESSION['msg_empleados'] = $mensaje;
        header('Location: gestion_empleados.php'); exit;
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
$empleados = [];
try { $empleados = $api->personal('/gestion-empleados/', 'GET', $token); }
catch (Throwable $e) { $error = $e->getMessage(); }
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Empleados | AlquilerExpress</title><link rel="stylesheet" href="assets/alquileres.css"></head><body>
<header class="ae-top"><div class="ae-brand">Alquiler<span>Express</span> <small>· Administración</small></div><nav><a href="dashboard.php">Inicio</a><a href="vehiculos.php">Vehículos</a><a href="alquileres.php">Alquileres</a><a class="actual" href="gestion_empleados.php">Empleados</a><form action="logout.php" method="post" class="inline"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><button class="nav-button">Salir</button></form></nav></header>
<main class="ae-container"><div class="ae-heading"><div><span class="eyebrow">CONTROL DE ACCESOS</span><h1>Gestión de empleados</h1><p>Administrá quién puede operar los alquileres. Las cuentas desactivadas dejan de tener acceso a la API.</p></div></div>
<?php if ($mensaje): ?><div class="alert ok"><?= escapar($mensaje) ?></div><?php endif; ?><?php if ($error): ?><div class="alert error"><?= escapar($error) ?></div><?php endif; ?>
<section class="panel"><h2>Crear empleado</h2><form class="ae-form cols4" method="post"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><input type="hidden" name="accion" value="crear"><label>Nombre <input name="nombre" required minlength="2" maxlength="80"></label><label>Correo <input name="correo" type="email" required></label><label>Contraseña inicial (12+ caracteres) <input type="password" name="password" minlength="12" required autocomplete="new-password"></label><div class="form-action"><button class="btn primary">Crear cuenta</button></div></form></section>
<section class="panel"><h2>Empleados registrados (<?= count($empleados) ?>)</h2><?php if (!$empleados): ?><p>No hay empleados registrados todavía.</p><?php endif; ?>
<?php foreach ($empleados as $e): ?><form method="post" class="employee-card ae-form"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
<div class="employee-title"><strong>#<?= (int)$e['id'] ?> · <?= escapar($e['nombre'] ?? '') ?></strong><span class="pill"><?= !empty($e['activo']) ? 'Activo' : 'Inactivo' ?></span></div>
<div class="cols4"><label>Nombre <input name="nombre" value="<?= escapar($e['nombre'] ?? '') ?>" required></label><label>Correo <input type="email" name="correo" value="<?= escapar($e['correo'] ?? '') ?>" required></label><label>Contraseña nueva (opcional) <input type="password" name="password" minlength="12" placeholder="Dejar en blanco" autocomplete="new-password"></label><label>Acceso <select name="activo"><option value="1" <?= !empty($e['activo']) ? 'selected' : '' ?>>Habilitado</option><option value="0" <?= empty($e['activo']) ? 'selected' : '' ?>>Bloqueado</option></select></label></div>
<button class="btn small primary">Guardar cambios</button></form><?php endforeach; ?></section>
</main></body></html>
