<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$error = '';
$exito = false;
$nombre = '';
$correo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $correo = trim((string)($_POST['correo'] ?? ''));
    $controlador = new RegistroAdministradorController(
        new RegistroAdministradorService(new ClienteApi()),
        $sesion
    );
    $error = $controlador->procesar($_POST);
    $exito = $error === '';
    if ($exito) {
        $nombre = '';
        $correo = '';
    }
}
$administrador = $sesion->datosAdministrador();
$fotoDisponible = (new FotoAdministradorService())->existe((int)($administrador['id'] ?? 0));
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Crear administrador | AlquilerExpress</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/crear_admin.css?v=6">
  <link rel="stylesheet" href="assets/admin-mobile.css?v=1">
</head>
<body class="dashboard-body">
  <div class="app-layout">
    <header class="mobile-admin-header" aria-label="Encabezado administrativo">
      <div class="mobile-admin-identity">
        <a href="dashboard.php" aria-label="AlquilerExpress: inicio del panel"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"></a>
        <span>Administración</span>
      </div>
      <button class="mobile-nav-open" type="button" aria-label="Abrir menú de navegación" aria-controls="admin-sidebar" aria-expanded="false" data-admin-menu-open>☰</button>
    </header>
    <button class="mobile-nav-backdrop" type="button" aria-label="Cerrar menú de navegación" data-admin-menu-backdrop hidden></button>
    <aside class="sidebar" id="admin-sidebar" aria-label="Menú de administración">
      <div class="sidebar-brand"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"><button class="mobile-nav-close" type="button" aria-label="Cerrar menú" data-admin-menu-close>×</button></div>
      <span class="sidebar-label">PANEL DE CONTROL</span>
      <nav aria-label="Navegación administrativa">
        <a class="nav-link" href="dashboard.php"><span class="nav-icon">▦</span> Vista general</a>
        <a class="nav-link current" href="crear_admin.php"><span class="nav-icon">♙</span> Crear administrador</a>
        <a class="nav-link" href="perfil.php"><span class="nav-icon">◉</span> Mi perfil</a>
        <span class="nav-link disabled"><span class="nav-icon">◈</span> Vehículos <small>Próximamente</small></span>
        <span class="nav-link disabled"><span class="nav-icon">♙</span> Clientes <small>Próximamente</small></span>
        <span class="nav-link disabled"><span class="nav-icon">▤</span> Alquileres <small>Próximamente</small></span>
        <span class="nav-link disabled"><span class="nav-icon">▧</span> Facturas <small>Próximamente</small></span>
      </nav>
      <div class="sidebar-bottom">
        <a class="side-user" href="perfil.php" aria-label="Abrir mi perfil"><div class="initials"><?php if ($fotoDisponible): ?><img src="foto_admin.php" alt="Foto de perfil"><?php else: ?><?= escapar(strtoupper(substr($administrador['nombre'], 0, 1))) ?><?php endif; ?></div><div><strong><?= escapar($administrador['nombre']) ?></strong><small>Administrador</small></div></a>
        <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><button class="logout-button" type="submit">Cerrar sesión <span aria-hidden="true">↗</span></button></form>
      </div>
    </aside>
    <main class="dashboard-main">
      <header class="topbar"><div><span class="eyebrow">ALQUILEREXPRESS / ADMINISTRACIÓN</span><h1>Crear administrador</h1></div><span class="top-status"><span class="status-dot"></span> Acceso controlado</span></header>

      <section class="admin-create-intro">
        <div><span class="eyebrow">GESTIÓN DE ACCESOS</span><h2>Agregá un miembro al equipo</h2><p>Para dar acceso administrativo necesitás confirmar una <strong>clave exclusiva de autorización</strong>, diferente de la contraseña de inicio de sesión.</p></div>
        <div class="admin-create-mark" aria-hidden="true">+</div>
      </section>

      <div class="admin-create-grid">
        <section class="admin-create-card" aria-labelledby="tituloRegistro">
          <div class="admin-create-card-title"><h2 id="tituloRegistro">Datos del nuevo administrador</h2><p>Completá los campos para crear una cuenta de administración.</p></div>
          <?php if ($exito): ?><div class="success-box" role="status">Administrador creado correctamente. Ya puede iniciar sesión en el portal.</div><?php endif; ?>
          <?php if ($error !== ''): ?><div class="error-box" role="alert"><?= escapar($error) ?></div><?php endif; ?>
          <form action="crear_admin.php" method="post" class="login-form">
            <input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>">
            <label for="nombre">Nombre completo</label>
            <input id="nombre" name="nombre" type="text" placeholder="Nombre del administrador" maxlength="80" autocomplete="name" required value="<?= escapar($nombre) ?>">
            <label for="correo">Correo electrónico</label>
            <input id="correo" name="correo" type="email" placeholder="correo@ejemplo.com" maxlength="120" autocomplete="email" required value="<?= escapar($correo) ?>">
            <label for="contrasena">Contraseña del nuevo administrador</label>
            <div class="admin-password-field">
              <input id="contrasena" name="contrasena" type="password" placeholder="Mínimo 12 caracteres" minlength="12" autocomplete="new-password" required>
              <button class="admin-password-toggle" type="button" aria-label="Mostrar contraseña" aria-controls="contrasena" aria-pressed="false" data-password-toggle>
                <svg class="admin-eye-open" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="admin-eye-closed" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1C11.1 5 11.5 5 12 5c6.4 0 10 7 10 7a15.3 15.3 0 0 1-3.2 4.1"/><path d="M6.5 6.5C3.6 8.5 2 12 2 12s3.6 7 10 7c1.9 0 3.6-.6 5-1.5"/><path d="M10 10a3 3 0 0 0 4 4"/></svg>
              </button>
            </div>
            <label for="confirmacion">Confirmar contraseña</label>
            <div class="admin-password-field">
              <input id="confirmacion" name="confirmacion" type="password" placeholder="Repetí la contraseña" minlength="12" autocomplete="new-password" required>
              <button class="admin-password-toggle" type="button" aria-label="Mostrar contraseña" aria-controls="confirmacion" aria-pressed="false" data-password-toggle>
                <svg class="admin-eye-open" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="admin-eye-closed" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1C11.1 5 11.5 5 12 5c6.4 0 10 7 10 7a15.3 15.3 0 0 1-3.2 4.1"/><path d="M6.5 6.5C3.6 8.5 2 12 2 12s3.6 7 10 7c1.9 0 3.6-.6 5-1.5"/><path d="M10 10a3 3 0 0 0 4 4"/></svg>
              </button>
            </div>
            <div class="admin-create-secret">
              <label for="clave_exclusiva">Clave exclusiva para autorizar la creación</label>
              <div class="admin-password-field">
              <input id="clave_exclusiva" name="clave_exclusiva" type="password" placeholder="Clave de autorización" autocomplete="off" required>
              <button class="admin-password-toggle" type="button" aria-label="Mostrar contraseña" aria-controls="clave_exclusiva" aria-pressed="false" data-password-toggle>
                <svg class="admin-eye-open" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="admin-eye-closed" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1C11.1 5 11.5 5 12 5c6.4 0 10 7 10 7a15.3 15.3 0 0 1-3.2 4.1"/><path d="M6.5 6.5C3.6 8.5 2 12 2 12s3.6 7 10 7c1.9 0 3.6-.6 5-1.5"/><path d="M10 10a3 3 0 0 0 4 4"/></svg>
              </button>
            </div>
              <p>La clave se verifica en FastAPI. No se almacena en esta página ni en la cuenta creada.</p>
            </div>
            <button class="btn-primary" type="submit">Crear administrador <span aria-hidden="true">→</span></button>
          </form>
        </section>
        <aside class="admin-create-aside">
          <div class="admin-create-aside-icon" aria-hidden="true">AE</div>
          <h3>Dos contraseñas, funciones diferentes</h3>
          <div class="admin-create-step"><span>01</span><p><strong>Contraseña de la cuenta</strong> La usará el nuevo administrador para iniciar sesión.</p></div>
          <div class="admin-create-step"><span>02</span><p><strong>Clave exclusiva</strong> Solo autoriza la creación de cuentas administrativas.</p></div>
          <p class="admin-create-footnote">Solo un administrador con sesión activa puede abrir esta página. La clave exclusiva se comprueba adicionalmente en Python.</p>
        </aside>
      </div>
      <footer class="dashboard-footer">© 2026 AlquilerExpress · Panel administrativo</footer>
    </main>
  </div>
  <script src="assets/admin-password-toggle.js" defer></script>
  <script src="assets/admin-mobile-nav.js?v=1" defer></script>
</body>
</html>
