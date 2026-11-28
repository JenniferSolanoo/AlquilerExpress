<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->iniciar();
if ($sesion->esAdministrador()) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
$correo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim((string)($_POST['correo'] ?? ''));
    $controlador = new LoginController(
        new AutenticacionService(new ClienteApi()),
        $sesion
    );
    $error = $controlador->procesar($_POST);
    if ($error === '') {
        header('Location: dashboard.php');
        exit;
    }
}
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administración | AlquilerExpress</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/login.css?v=4">
</head>
<body class="login-body">
  <main class="login-layout">
    <section class="login-brand" aria-label="AlquilerExpress">
      <div class="brand-mark"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"></div>
      <div class="login-brand-copy">
        <span class="eyebrow light">PORTAL INTERNO</span>
        <h1>Un solo lugar para gestionar cada viaje.</h1>
        <p>Vehículos, clientes y reservas organizados para que tu equipo trabaje mejor.</p>
      </div>
      <span class="brand-footer">ALQUILEREXPRESS · ADMINISTRACIÓN</span>
    </section>
    <section class="login-side">
      <div class="login-card">
        <div class="tiny-icon" aria-hidden="true">AE</div>
        <span class="eyebrow">ACCESO ADMINISTRATIVO</span>
        <h2>Bienvenido de nuevo</h2>
        <p class="login-desc">Ingresá con el correo y la contraseña de tu cuenta administrativa.</p>
        <?php if ($error !== ''): ?>
        <div class="error-box" role="alert"><?= escapar($error) ?></div>
        <?php endif; ?>
        <form action="login.php" method="post" class="login-form">
          <input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>">
          <label for="correo">Correo electrónico</label>
          <input id="correo" type="email" name="correo" placeholder="administrador@ejemplo.com" autocomplete="username" value="<?= escapar($correo ?? '') ?>" required maxlength="120">
          <label for="contrasena">Contraseña</label>
          <input id="contrasena" type="password" name="contrasena" placeholder="Ingresá tu contraseña" autocomplete="current-password" required>
          <button class="btn-primary" type="submit">Ingresar al panel <span aria-hidden="true">→</span></button>
        </form>
        <div class="login-divider"></div>
        <p class="login-note">Acceso exclusivo para personal autorizado. Si no tenés una cuenta administrativa, solicitá su creación al responsable del sistema.</p>
      </div>
      <span class="bottom-note">© 2026 AlquilerExpress · Tu camino, nuestra prioridad.</span>
    </section>
  </main>
</body>
</html>
