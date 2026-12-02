<?php
declare(strict_types=1);
/*
 * AlquilerExpress | perfil
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Consulta y edición del perfil administrativo.
 */

require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$mensaje = '';
$error = '';
$fotoServicio = new FotoAdministradorService();
$administradorInicial = $sesion->datosAdministrador();
$idSesion = (int)($administradorInicial['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array((string)($_POST['accion'] ?? ''), ['foto', 'quitar_foto'], true)) {
    if (!$sesion->csrfValido((string)($_POST['csrf'] ?? ''))) {
        $error = 'El formulario expiró. Recargá la página.';
    } else {
        try {
            if ($_POST['accion'] === 'foto') {
                $fotoServicio->guardar($idSesion, $_FILES['foto_perfil'] ?? []);
                $mensaje = 'Tu foto de perfil se actualizó correctamente.';
            } else {
                $fotoServicio->eliminar($idSesion);
                $mensaje = 'Se quitó tu foto de perfil.';
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            $error = 'No se pudo procesar la foto. Comprobá los permisos de almacenamiento.';
        }
    }
}

$api = new ClienteApi();
$avisoApi = '';
$puedeEditar = false;
try {
    $openapi = $api->obtener('/openapi.json');
    $puedeEditar = isset($openapi['paths']['/usuarios/{usuario_id}/perfil']['put']);
    if (!$puedeEditar) {
        $avisoApi = 'La API no tiene disponible la edición de datos o contraseñas. Reiniciá FastAPI desde Archivos_de_apoyo/backend. La foto de perfil sí se puede cambiar aquí.';
    }
} catch (RuntimeException $ex) {
    $avisoApi = 'No se pudo conectar con FastAPI en el puerto 8000. La edición de nombre y contraseña requiere iniciar la API, pero la foto de perfil se puede cambiar normalmente.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array((string)($_POST['accion'] ?? ''), ['foto', 'quitar_foto'], true) && $puedeEditar) {
    $controlador = new PerfilAdministradorController(new PerfilAdministradorService($api), $sesion);
    $resultado = $controlador->procesar($_POST);
    $mensaje = $resultado['mensaje'];
    $error = $resultado['error'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array((string)($_POST['accion'] ?? ''), ['foto', 'quitar_foto'], true)) {
    $error = 'No se guardaron cambios. Primero iniciá la versión actualizada de FastAPI desde la carpeta backend.';
}
$administrador = $sesion->datosAdministrador();
$nombre = (string)($administrador['nombre'] ?? 'Administrador');
$correo = (string)($administrador['correo'] ?? '');
$id = (int)($administrador['id'] ?? 0);
$inicial = preg_match('/^./u', $nombre, $letra) ? strtoupper($letra[0]) : 'A';
$tieneFoto = $fotoServicio->existe($id);
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi perfil | AlquilerExpress</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/perfil.css?v=5">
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
        <a class="nav-link" href="gestion_usuarios.php"><span class="nav-icon">♙</span> Gestión de usuarios</a>
        <a class="nav-link current" href="perfil.php" aria-current="page"><span class="nav-icon">◉</span> Mi perfil</a>
        <a class="nav-link" href="vehiculos.php"><span class="nav-icon">◈</span> Vehículos</a>

        <a class="nav-link" href="alquileres.php"><span class="nav-icon">▤</span> Alquileres</a>
        <a class="nav-link" href="facturas.php"><span class="nav-icon">▧</span> Facturas</a>
      </nav>
      <div class="sidebar-bottom">
        <a class="side-user" href="perfil.php" aria-label="Mi perfil"><div class="initials"><?php if ($tieneFoto): ?><img src="foto_admin.php" alt="Foto de perfil"><?php else: ?><?= escapar($inicial) ?><?php endif; ?></div><div><strong><?= escapar($nombre) ?></strong><small>Administrador</small></div></a>
        <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><button class="logout-button" type="submit">Cerrar sesión <span aria-hidden="true">↗</span></button></form>
      </div>
    </aside>

    <main class="dashboard-main profile-main">
      <header class="topbar"><div><span class="eyebrow">ALQUILEREXPRESS / ADMINISTRACIÓN</span><h1>Mi perfil</h1></div><span class="top-status"><span class="status-dot"></span> Cuenta administrativa</span></header>
      <a class="profile-back" href="dashboard.php">← Volver al panel</a>

      <section class="profile-cover" aria-label="Resumen de la cuenta">
        <div class="profile-cover-content">
          <div class="profile-avatar-wrap">
            <span class="profile-avatar" aria-hidden="true">
              <img data-avatar-img src="<?= $tieneFoto ? 'foto_admin.php' : '' ?>" alt="" <?= $tieneFoto ? '' : 'hidden' ?>>
              <span data-avatar-inicial <?= $tieneFoto ? 'hidden' : '' ?>><?= escapar($inicial) ?></span>
            </span>
            <button class="profile-avatar-edit" type="button" id="editar-foto" aria-label="Cambiar foto de perfil" title="Cambiar foto de perfil" aria-haspopup="dialog" aria-controls="avatar-dialog">✎</button>
          </div>
          <div>
            <span class="profile-overline">PERFIL ADMINISTRATIVO</span>
            <h2><?= escapar($nombre) ?></h2>
            <p><?= escapar($correo) ?></p>
            <span class="profile-chip"><span class="profile-chip-dot"></span> Administrador activo</span>
          </div>
        </div>
      </section>

      <?php if ($avisoApi !== ''): ?><div class="profile-alert notice" role="status"><?= escapar($avisoApi) ?></div><?php endif; ?>
      <?php if ($mensaje !== ''): ?><div class="profile-alert success" role="status"><?= escapar($mensaje) ?></div><?php endif; ?>
      <?php if ($error !== ''): ?><div class="profile-alert error" role="alert"><?= escapar($error) ?></div><?php endif; ?>

      <div class="profile-grid">
        <section class="profile-card" aria-labelledby="datos-titulo">
          <div class="profile-card-heading"><span class="profile-icon" aria-hidden="true">✎</span><div><h3 id="datos-titulo">Información personal</h3><p>Actualizá los datos asociados a tu cuenta de administrador.</p></div></div>
          <form class="profile-form" method="post" action="perfil.php" autocomplete="on">
            <input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>">
            <input type="hidden" name="accion" value="datos">
            <div class="profile-form-row">
              <div class="profile-field"><label for="nombre">Nombre completo</label><input id="nombre" name="nombre" type="text" autocomplete="name" minlength="2" maxlength="80" value="<?= escapar($nombre) ?>" required></div>
              <div class="profile-field"><label for="id">Identificador</label><input id="id" type="text" value="ADM-<?= escapar(str_pad((string)$id, 3, '0', STR_PAD_LEFT)) ?>" readonly></div>
            </div>
            <div class="profile-field"><label for="correo">Correo electrónico</label><input id="correo" name="correo" type="email" autocomplete="email" maxlength="120" value="<?= escapar($correo) ?>" required></div>
            <div class="profile-field"><label for="rol">Rol asignado</label><input id="rol" type="text" value="Administrador del sistema" readonly><p class="profile-help">El rol no se puede modificar desde el perfil.</p></div>
            <hr class="profile-separator">
            <div class="profile-field"><label for="contrasena_actual_datos">Confirmá tu contraseña actual</label><input id="contrasena_actual_datos" type="password" name="contrasena_actual" autocomplete="current-password" placeholder="Escribí tu contraseña para guardar" required></div>
            <div class="profile-form-footer"><p>Los cambios se reflejarán en tu sesión al guardarlos.</p><button class="profile-btn" type="submit" <?= $puedeEditar ? '' : 'disabled title="Reiniciá FastAPI para habilitar la edición"' ?>>Guardar cambios →</button></div>
          </form>
        </section>

        <div class="profile-stack">
          <section class="profile-card" aria-labelledby="cuenta-titulo">
            <div class="profile-card-heading"><span class="profile-icon" aria-hidden="true">◈</span><div><h3 id="cuenta-titulo">Detalles de la cuenta</h3><p>Información básica de tu acceso.</p></div></div>
            <div class="profile-facts">
              <div class="profile-fact"><span class="fact-label">Tipo de usuario</span><strong>Administrador</strong></div>
              <div class="profile-fact"><span class="fact-label">ID de cuenta</span><strong>#<?= escapar((string)$id) ?></strong></div>
              <div class="profile-fact"><span class="fact-label">Estado</span><span class="profile-badge">Activo</span></div>
              <div class="profile-fact"><span class="fact-label">Tiempo de inactividad</span><strong>10 minutos</strong></div>
            </div>
          </section>

          <section class="profile-card" aria-labelledby="seguridad-titulo">
            <div class="profile-card-heading"><span class="profile-icon" aria-hidden="true">⌑</span><div><h3 id="seguridad-titulo">Cambiar contraseña</h3><p>Protegé el acceso a tu cuenta.</p></div></div>
            <form class="profile-form" method="post" action="perfil.php" autocomplete="on">
              <input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>">
              <input type="hidden" name="accion" value="contrasena">
              <div class="profile-field"><label for="contrasena_actual">Contraseña actual</label><input id="contrasena_actual" type="password" name="contrasena_actual" autocomplete="current-password" required></div>
              <div class="profile-field"><label for="contrasena_nueva">Nueva contraseña</label><input id="contrasena_nueva" type="password" name="contrasena_nueva" autocomplete="new-password" minlength="12" maxlength="128" required><p class="profile-help">Usá al menos 12 caracteres.</p></div>
              <div class="profile-field"><label for="confirmar_contrasena">Confirmar nueva contraseña</label><input id="confirmar_contrasena" type="password" name="confirmar_contrasena" autocomplete="new-password" minlength="12" maxlength="128" required></div>
              <button class="profile-btn" type="submit" <?= $puedeEditar ? '' : 'disabled title="Reiniciá FastAPI para habilitar la edición"' ?>>Actualizar contraseña →</button>
            </form>
            <div class="profile-tip"><span aria-hidden="true">ⓘ</span><span>Por seguridad, nunca compartás tus credenciales administrativas.</span></div>
          </section>
        </div>
      </div>
      <footer class="dashboard-footer profile-bottom">
        <span>© 2026 AlquilerExpress · Panel administrativo</span>
        <span class="footer-note">Acceso privado · Gestión de cuenta</span>
      </footer>
    </main>
  </div>
  <!-- El editor se abre desde el lápiz; no ocupa espacio en la página. -->
  <dialog class="avatar-dialog" id="avatar-dialog" aria-labelledby="avatar-dialog-title" aria-describedby="avatar-dialog-descripcion">
    <div class="avatar-dialog-inner">
      <div class="avatar-dialog-heading">
        <div><span class="avatar-dialog-overline">ALQUILEREXPRESS</span><h2 id="avatar-dialog-title">Foto de perfil</h2></div>
        <button class="avatar-dialog-close" type="button" data-avatar-close aria-label="Cerrar editor">×</button>
      </div>
      <p class="avatar-dialog-description" id="avatar-dialog-descripcion">Elegí una foto para tu cuenta administrativa.</p>
      <form id="form-foto" method="post" action="perfil.php" enctype="multipart/form-data" class="avatar-dialog-form">
        <input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>">
        <input type="hidden" name="accion" value="foto">
        <div class="avatar-dialog-preview" aria-label="Vista previa de la fotografía">
          <img id="avatar-previa-imagen" src="<?= $tieneFoto ? 'foto_admin.php' : '' ?>" alt="Vista previa" <?= $tieneFoto ? '' : 'hidden' ?>>
          <span id="avatar-previa-inicial" <?= $tieneFoto ? 'hidden' : '' ?>><?= escapar($inicial) ?></span>
        </div>
        <input id="foto_perfil" name="foto_perfil" class="avatar-dialog-input" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="foto-ayuda avatar-file-name">
        <label class="avatar-dialog-picker" for="foto_perfil">Seleccionar imagen</label>
        <p class="avatar-dialog-file-name" id="avatar-file-name" aria-live="polite">Ningún archivo seleccionado</p>
        <p class="avatar-dialog-help" id="foto-ayuda">JPG, PNG o WebP · máximo 3 MB · hasta 4096 × 4096 píxeles.</p>
        <p class="avatar-dialog-error" id="avatar-error" role="alert" hidden></p>
        <button class="profile-btn avatar-dialog-save" id="boton-guardar-foto" type="submit" disabled>Guardar foto</button>
      </form>
      <?php if ($tieneFoto): ?>
        <form class="avatar-dialog-remove-form" method="post" action="perfil.php" onsubmit="return confirm('¿Quitar la foto de tu perfil?');">
          <input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>">
          <input type="hidden" name="accion" value="quitar_foto">
          <button class="avatar-dialog-remove" type="submit">Quitar foto actual</button>
        </form>
      <?php endif; ?>
    </div>
  </dialog>
  <script src="assets/admin-mobile-nav.js?v=1" defer></script>
  <script src="assets/admin-avatar.js?v=2" defer></script>
</body>
</html>
