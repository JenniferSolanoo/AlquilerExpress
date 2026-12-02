<?php
declare(strict_types=1);
/*
 * AlquilerExpress | gestion_usuarios
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Gestión de usuarios con autorización adicional.
 */

require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$administrador = $sesion->datosAdministrador();
$fotoDisponible = (new FotoAdministradorService())->existe((int)($administrador['id'] ?? 0));
$api = new ClienteApi();
$tipo = (($_GET['tipo'] ?? $_POST['tipo'] ?? 'administradores') === 'clientes') ? 'clientes' : 'administradores';
$error = '';
$mensaje = '';

if (($_SESSION['gestion_hasta'] ?? 0) <= time()) {
    unset($_SESSION['gestion_token'], $_SESSION['gestion_hasta']);
}
$token = (string)($_SESSION['gestion_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesion->csrfValido((string)($_POST['csrf'] ?? ''))) {
        $error = 'El formulario expiró. Actualizá la página.';
    } else {
        $accion = (string)($_POST['accion'] ?? '');
        try {
            if ($accion === 'desbloquear') {
                $clave = (string)($_POST['clave_gestion'] ?? '');
                $resultado = $api->publicar('/gestion-usuarios/desbloquear', ['clave' => $clave]);
                $_SESSION['gestion_token'] = (string)$resultado['token'];
                $_SESSION['gestion_hasta'] = time() + (int)($resultado['vence_en_segundos'] ?? 480) - 5;
                $token = (string)$_SESSION['gestion_token'];
                $mensaje = 'Acceso autorizado. Ya podés administrar usuarios.';
            } elseif ($accion === 'bloquear') {
                unset($_SESSION['gestion_token'], $_SESSION['gestion_hasta']);
                $token = '';
                $mensaje = 'Gestión de usuarios bloqueada.';
            } else {
                if ($token === '') {
                    throw new RuntimeException('Primero ingresá la clave especial de gestión.');
                }
                $id = (int)($_POST['id'] ?? 0);
                $ruta = '/gestion-usuarios/' . $tipo;
                if ($accion === 'crear') {
                    if ($tipo === 'administradores') {
                        $clave = (string)($_POST['password'] ?? '');
                        if ($clave !== (string)($_POST['confirmar'] ?? '')) {
                            throw new InvalidArgumentException('Las contraseñas del administrador no coinciden.');
                        }
                        $datos = [
                            'nombre' => trim((string)($_POST['nombre'] ?? '')),
                            'correo' => trim((string)($_POST['correo'] ?? '')),
                            'password' => $clave, 'rol' => 'admin',
                        ];
                    } else {
                        $datos = [
                            'nombre' => trim((string)($_POST['nombre'] ?? '')),
                            'apellido' => trim((string)($_POST['apellido'] ?? '')),
                            'correo' => trim((string)($_POST['correo'] ?? '')),
                            'telefono' => trim((string)($_POST['telefono'] ?? '')),
                            'licencia' => trim((string)($_POST['licencia'] ?? '')),
                            'password' => (string)($_POST['password'] ?? ''),
                            'nacionalidad' => (string)($_POST['nacionalidad'] ?? 'hondurena'),
                            'dni' => trim((string)($_POST['dni'] ?? '')) ?: null,
                            'pasaporte' => trim((string)($_POST['pasaporte'] ?? '')) ?: null,
                            'pais' => trim((string)($_POST['pais'] ?? 'Honduras')),
                            'aceptarTerminos' => true,
                        ];
                        if (strlen($datos['password']) < 8) {
                            throw new InvalidArgumentException('La contraseña del cliente requiere al menos 8 caracteres.');
                        }
                    }
                    $api->gestion($ruta, 'POST', $token, $datos);
                    $mensaje = 'Usuario creado correctamente.';
                } elseif ($accion === 'editar' && $id > 0) {
                    if ($tipo === 'administradores') {
                        if ($id === (int)($administrador['id'] ?? 0)) {
                            throw new InvalidArgumentException('Para editar tu propia cuenta utilizá Mi perfil.');
                        }
                        $datos = [
                            'nombre' => trim((string)($_POST['nombre'] ?? '')),
                            'correo' => trim((string)($_POST['correo'] ?? '')),
                            'activo' => ($_POST['activo'] ?? '1') === '1',
                        ];
                    } else {
                        $datos = [
                            'nombre' => trim((string)($_POST['nombre'] ?? '')),
                            'apellido' => trim((string)($_POST['apellido'] ?? '')),
                            'correo' => trim((string)($_POST['correo'] ?? '')),
                            'telefono' => trim((string)($_POST['telefono'] ?? '')),
                            'licencia' => trim((string)($_POST['licencia'] ?? '')),
                            'activo' => ($_POST['activo'] ?? '1') === '1',
                            'nacionalidad' => (string)($_POST['nacionalidad'] ?? 'hondurena'),
                            'dni' => trim((string)($_POST['dni'] ?? '')) ?: null,
                            'pasaporte' => trim((string)($_POST['pasaporte'] ?? '')) ?: null,
                            'pais' => trim((string)($_POST['pais'] ?? 'Honduras')),
                        ];
                    }
                    $nueva = (string)($_POST['password'] ?? '');
                    if ($nueva !== '') { $datos['password'] = $nueva; }
                    $api->gestion($ruta . '/' . $id, 'PUT', $token, $datos);
                    $mensaje = 'Usuario actualizado correctamente.';
                } elseif ($accion === 'eliminar' && $id > 0) {
                    if ($tipo === 'administradores' && $id === (int)($administrador['id'] ?? 0)) {
                        throw new InvalidArgumentException('No podés eliminar tu propia sesión administrativa.');
                    }
                    $api->gestion($ruta . '/' . $id, 'DELETE', $token);
                    $mensaje = 'Usuario eliminado correctamente.';
                } else {
                    throw new InvalidArgumentException('Operación inválida.');
                }
            }
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
            if (str_contains($error, 'Gestión bloqueada')) {
                unset($_SESSION['gestion_token'], $_SESSION['gestion_hasta']);
                $token = '';
            }
        }
    }
}

$registros = [];
if ($token !== '') {
    try {
        $registros = $api->gestion('/gestion-usuarios/' . $tipo, 'GET', $token);
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
        if (str_contains($error, 'Gestión bloqueada')) {
            unset($_SESSION['gestion_token'], $_SESSION['gestion_hasta']);
            $token = '';
        }
    }
}
$csrf = $sesion->tokenCsrf();
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestión de usuarios | AlquilerExpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/dashboard.css?v=7"><link rel="stylesheet" href="assets/admin-mobile.css?v=1"><link rel="stylesheet" href="assets/gestion-usuarios.css?v=1">
</head>
<body class="dashboard-body"><div class="app-layout">
<header class="mobile-admin-header"><div class="mobile-admin-identity"><a href="dashboard.php"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"></a><span>Administración</span></div><button class="mobile-nav-open" type="button" aria-label="Abrir menú" aria-controls="admin-sidebar" aria-expanded="false" data-admin-menu-open>☰</button></header>
<button class="mobile-nav-backdrop" type="button" aria-label="Cerrar menú" data-admin-menu-backdrop hidden></button>
<aside class="sidebar" id="admin-sidebar" aria-label="Menú de administración">
<div class="sidebar-brand"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"><button class="mobile-nav-close" type="button" aria-label="Cerrar menú" data-admin-menu-close>×</button></div>
<span class="sidebar-label">PANEL DE CONTROL</span><nav aria-label="Navegación administrativa">
<a class="nav-link" href="dashboard.php"><span class="nav-icon">▦</span> Vista general</a>
<a class="nav-link current" href="gestion_usuarios.php"><span class="nav-icon">♙</span> Gestión de usuarios</a>
<a class="nav-link" href="perfil.php"><span class="nav-icon">◉</span> Mi perfil</a>
<a class="nav-link" href="vehiculos.php"><span class="nav-icon">◈</span> Vehículos</a>
<a class="nav-link" href="alquileres.php"><span class="nav-icon">▤</span> Alquileres</a>
<a class="nav-link" href="facturas.php"><span class="nav-icon">▧</span> Facturas</a>
</nav><div class="sidebar-bottom"><a class="side-user" href="perfil.php"><div class="initials"><?php if ($fotoDisponible): ?><img src="foto_admin.php" alt="Foto de perfil"><?php else: ?><?= escapar(strtoupper(substr((string)$administrador['nombre'], 0, 1))) ?><?php endif; ?></div><div><strong><?= escapar((string)$administrador['nombre']) ?></strong><small>Administrador</small></div></a>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><button class="logout-button" type="submit">Cerrar sesión <span>↗</span></button></form></div></aside>
<main class="dashboard-main gestion-main">
<header class="topbar"><div><span class="eyebrow">ALQUILEREXPRESS / ADMINISTRACIÓN</span><h1>Gestión de usuarios</h1><p>Administradores y clientes, desde un solo lugar.</p></div><span class="top-status"><span class="status-dot"></span> Acceso protegido</span></header>
<?php if ($error): ?><p class="gestion-alert gestion-error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<?php if ($mensaje): ?><p class="gestion-alert gestion-ok" role="status"><?= escapar($mensaje) ?></p><?php endif; ?>
<?php if ($token === ''): ?>
<section class="gestion-panel gestion-lock"><span class="gestion-lock-icon"></span><h2>Autorizar gestión de usuarios</h2><p>Ingresá la contraseña exclusiva. Es diferente de la contraseña con la que iniciaste sesión. El permiso dura 8 minutos.</p>
<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="desbloquear"><input type="hidden" name="tipo" value="<?= escapar($tipo) ?>">
<label for="clave_gestion">Contraseña de gestión</label><input id="clave_gestion" type="password" name="clave_gestion" minlength="12" maxlength="256" autocomplete="off" required autofocus>
<button type="submit" class="gestion-btn primary">Desbloquear usuarios →</button></form><p class="gestion-hint">La clave se valida en FastAPI y no se guarda en el navegador.</p></section>
<?php else: ?>
<div class="gestion-toolbar"><div class="gestion-tabs"><a href="gestion_usuarios.php?tipo=administradores" class="<?= $tipo === 'administradores' ? 'active' : '' ?>">Administradores</a><a href="gestion_usuarios.php?tipo=clientes" class="<?= $tipo === 'clientes' ? 'active' : '' ?>">Clientes</a></div>
<form method="post"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="bloquear"><button type="submit" class="gestion-btn ghost"> Bloquear gestión</button></form></div>
<div class="gestion-columns"><section class="gestion-panel"><h2>Crear <?= $tipo === 'administradores' ? 'administrador' : 'cliente' ?></h2>
<form method="post" class="gestion-form"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="crear"><input type="hidden" name="tipo" value="<?= escapar($tipo) ?>">
<div class="gestion-grid"><label>Nombre<input type="text" name="nombre" maxlength="80" required></label>
<?php if ($tipo === 'clientes'): ?><label>Apellido<input type="text" name="apellido" maxlength="80" required></label><?php endif; ?>
<label>Correo electrónico<input type="email" name="correo" maxlength="120" required></label>
<?php if ($tipo === 'clientes'): ?>
<label>Teléfono<input type="text" name="telefono" required></label><label>Licencia<input type="text" name="licencia" required></label>
<label>Nacionalidad<select name="nacionalidad"><option value="hondurena">Hondureña</option><option value="extranjera">Extranjera</option></select></label>
<label>DNI (13 dígitos si es hondureña)<input type="text" name="dni" maxlength="13"></label>
<label>Pasaporte (si es extranjera)<input type="text" name="pasaporte"></label><label>País<input type="text" name="pais" value="Honduras"></label>
<?php endif; ?>
<label>Contraseña de la cuenta<input type="password" name="password" minlength="<?= $tipo === 'administradores' ? 12 : 8 ?>" autocomplete="new-password" required></label>
<?php if ($tipo === 'administradores'): ?><label>Confirmar contraseña<input type="password" name="confirmar" minlength="12" autocomplete="new-password" required></label><?php endif; ?>
</div><button type="submit" class="gestion-btn primary">+ Crear <?= $tipo === 'administradores' ? 'administrador' : 'cliente' ?></button></form>
</section><section class="gestion-panel gestion-listado"><div class="gestion-listado-head"><h2><?= $tipo === 'administradores' ? 'Administradores' : 'Clientes' ?> registrados</h2><span><?= count($registros) ?> en total</span></div>
<?php if (!$registros): ?><p>No hay registros para mostrar.</p><?php endif; ?>
<?php foreach ($registros as $usuario): $id = (int)$usuario['id']; $esPropio = $tipo === 'administradores' && $id === (int)($administrador['id'] ?? 0); ?>
<article class="gestion-user"><div class="gestion-user-top"><div class="gestion-user-identity"><span class="gestion-avatar"><?= escapar(strtoupper(substr((string)$usuario['nombre'], 0, 1))) ?></span><div><strong><?= escapar((string)$usuario['nombre']) ?><?= $tipo === 'clientes' ? ' '.escapar((string)($usuario['apellido'] ?? '')) : '' ?></strong><small>#<?= $id ?> · <?= escapar((string)$usuario['correo']) ?></small></div></div><span class="gestion-state <?= ($usuario['activo'] ?? true) ? 'on' : 'off' ?>"><?= ($usuario['activo'] ?? true) ? 'Activo' : 'Inactivo' ?></span></div>
<?php if ($esPropio): ?><p class="gestion-hint">Esta es tu cuenta. Editala en <a href="perfil.php">Mi perfil</a>.</p>
<?php else: ?><details class="gestion-details"><summary>Editar datos / estado / contraseña</summary><form method="post" class="gestion-form"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="editar"><input type="hidden" name="tipo" value="<?= escapar($tipo) ?>"><input type="hidden" name="id" value="<?= $id ?>"><div class="gestion-grid">
<label>Nombre<input name="nombre" value="<?= escapar((string)$usuario['nombre']) ?>" required></label>
<?php if ($tipo === 'clientes'): ?><label>Apellido<input name="apellido" value="<?= escapar((string)($usuario['apellido'] ?? '')) ?>"></label><?php endif; ?>
<label>Correo<input type="email" name="correo" value="<?= escapar((string)$usuario['correo']) ?>" required></label>
<label>Estado<select name="activo"><option value="1" <?= ($usuario['activo'] ?? true) ? 'selected' : '' ?>>Activo</option><option value="0" <?= !($usuario['activo'] ?? true) ? 'selected' : '' ?>>Inactivo</option></select></label>
<?php if ($tipo === 'clientes'): ?>
<label>Teléfono<input name="telefono" value="<?= escapar((string)($usuario['telefono'] ?? '')) ?>"></label>
<label>Licencia<input name="licencia" value="<?= escapar((string)($usuario['licencia'] ?? '')) ?>"></label>
<label>Nacionalidad<select name="nacionalidad"><option value="hondurena" <?= ($usuario['nacionalidad'] ?? 'hondurena') === 'hondurena' ? 'selected' : '' ?>>Hondureña</option><option value="extranjera" <?= ($usuario['nacionalidad'] ?? '') === 'extranjera' ? 'selected' : '' ?>>Extranjera</option></select></label>
<label>DNI<input name="dni" value="<?= escapar((string)($usuario['dni'] ?? '')) ?>"></label>
<label>Pasaporte<input name="pasaporte" value="<?= escapar((string)($usuario['pasaporte'] ?? '')) ?>"></label><label>País<input name="pais" value="<?= escapar((string)($usuario['pais'] ?? 'Honduras')) ?>"></label>
<?php endif; ?>
<label>Contraseña nueva (opcional)<input type="password" name="password" placeholder="Dejá vacío para conservarla" autocomplete="new-password"></label>
</div><button class="gestion-btn primary" type="submit">Guardar cambios</button></form>
<form method="post" class="gestion-delete" onsubmit="return confirm('¿Eliminar este usuario? Esta operación no se puede deshacer.');"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="tipo" value="<?= escapar($tipo) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="gestion-btn danger">Eliminar usuario</button></form></details><?php endif; ?>
</article>
<?php endforeach; ?></section></div>
<?php endif; ?><footer class="dashboard-footer">© 2026 AlquilerExpress · Gestión de usuarios</footer>
</main></div><script src="assets/admin-mobile-nav.js" defer></script></body></html>
