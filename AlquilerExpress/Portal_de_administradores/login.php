<?php
declare(strict_types=1);
/*
 * AlquilerExpress | login
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Formulario de inicio de sesión administrativo.
 */

require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->iniciar();
if ($sesion->esAdministrador()) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
$correo = '';

// El portal de clientes puede estar servido desde distintas raíces o puertos.
// Nunca usar una ruta predeterminada sin comprobarla: eso producía «Cannot GET».
function enlaceOrigenCliente(string $url, string $hostServidor): ?string
{
    if (strlen($url) > 1024 || $url === '') {
        return null;
    }
    $partes = parse_url($url);
    if (!is_array($partes)) {
        return null;
    }
    $protocolo = strtolower((string)($partes['scheme'] ?? ''));
    $host = strtolower((string)($partes['host'] ?? ''));
    $ruta = (string)($partes['path'] ?? '');
    $permitidos = array_unique(['127.0.0.1', 'localhost', '::1', strtolower($hostServidor)]);
    if (!in_array($protocolo, ['http', 'https'], true)
        || !in_array($host, $permitidos, true)
        || !preg_match('~(?:^|/)inicio\.html$~i', $ruta)
        || isset($partes['user']) || isset($partes['pass'])) {
        return null;
    }
    return $url;
}

function paginaInicioDisponible(string $url): bool
{
    if (!filter_var((string)ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return false;
    }
    $contexto = stream_context_create(['http' => [
        'method' => 'GET',
        'timeout' => 0.24,
        'follow_location' => 0,
        'ignore_errors' => true,
        'header' => "Connection: close\r\n",
    ]]);
    $contenido = @file_get_contents($url, false, $contexto);
    return $contenido !== false
        && str_contains($contenido, '<title>AlquilerExpress | Inicio de sesión</title>')
        && str_contains($contenido, 'id="formLogin"');
}

// Si el cliente entró a administración desde su propio inicio, usamos la URL
// exacta (incluidos el puerto y la estructura de carpetas) y la recordamos.
$hostServidor = (string)(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1'), PHP_URL_HOST) ?: '127.0.0.1');
$origenEnviado = trim((string)($_POST['origen_clientes'] ?? $_GET['origen_clientes'] ?? ''));
$origenValidado = enlaceOrigenCliente($origenEnviado, $hostServidor);
if ($origenValidado !== null) {
    $_SESSION['alquilerexpress_inicio_clientes'] = $origenValidado;
}
$urlInicioClientes = $origenValidado
    ?? enlaceOrigenCliente((string)($_SESSION['alquilerexpress_inicio_clientes'] ?? ''), $hostServidor);

// Si se abrió el login administrativo directamente, buscamos el archivo REAL
// en los puertos habituales de Live Server/Vite, sin presuponer la carpeta raíz.
if ($urlInicioClientes === null) {
    $hostEnNavegador = in_array($hostServidor, ['127.0.0.1', 'localhost', '::1'], true)
        ? $hostServidor : $hostServidor;
    $puertos = [5500, 5501, 5502, 5503, 5173, 3000];
    $rutas = ['/Portal_de_clientes/inicio.html', '/inicio.html', '/AlquilerExpress/Portal_de_clientes/inicio.html'];
    foreach ($puertos as $puerto) {
        foreach ($rutas as $ruta) {
            // Consultamos al servidor local de clientes, no a una URL arbitraria.
            $urlPrueba = "http://127.0.0.1:{$puerto}{$ruta}";
            if (paginaInicioDisponible($urlPrueba)) {
                $urlInicioClientes = "http://{$hostEnNavegador}:{$puerto}{$ruta}";
                break 2;
            }
        }
    }
}

// En ausencia de servidor cliente, el enlace no debe conducir a otro 404.
$clientesDisponible = $urlInicioClientes !== null;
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
          <input type="hidden" name="origen_clientes" value="<?= escapar((string)$urlInicioClientes) ?>">
          <input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>">
          <label for="correo">Correo electrónico</label>
          <input id="correo" type="email" name="correo" placeholder="administrador@ejemplo.com" autocomplete="username" value="<?= escapar($correo ?? '') ?>" required maxlength="120">
          <label for="contrasena">Contraseña</label>
          <input id="contrasena" type="password" name="contrasena" placeholder="Ingresá tu contraseña" autocomplete="current-password" required>
          <button class="btn-primary" type="submit">Ingresar al panel <span aria-hidden="true">→</span></button>
        </form>
        <?php if ($clientesDisponible): ?>
        <a class="client-return-link" href="<?= escapar($urlInicioClientes) ?>">
          <span aria-hidden="true">←</span> Volver al inicio de sesión de clientes
        </a>
        <?php else: ?>
        <p class="client-return-help" role="status">No se detecta el servidor del portal de clientes. Abrí primero <strong>Portal_de_clientes/inicio.html</strong> con Live Server y regresá a esta página. El enlace aparecerá automáticamente.</p>
        <?php endif; ?>
        <div class="login-divider"></div>
        <p class="login-note">Acceso exclusivo para personal autorizado. Si no tenés una cuenta administrativa, solicitá su creación al responsable del sistema.</p>
      </div>
      <span class="bottom-note">© 2026 AlquilerExpress · Tu camino, nuestra prioridad.</span>
    </section>
  </main>
</body>
</html>
