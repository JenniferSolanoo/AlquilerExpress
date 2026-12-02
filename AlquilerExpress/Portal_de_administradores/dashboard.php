<?php
declare(strict_types=1);
/*
 * AlquilerExpress | dashboard
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Panel de control y navegación administrativa.
 */

require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$administrador = $sesion->datosAdministrador();
$fotoDisponible = (new FotoAdministradorService())->existe((int)($administrador['id'] ?? 0));
$resumen = (new ResumenService(new ClienteApi(), $sesion->tokenPersonal()))->obtenerResumen();
$modulos = $resumen['tarjetas'];
$aviso = $resumen['aviso'];
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel de administración | AlquilerExpress</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/dashboard.css?v=7">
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
        <a class="nav-link current" href="dashboard.php"><span class="nav-icon">▦</span> Vista general</a>
        <a class="nav-link" href="gestion_usuarios.php"><span class="nav-icon">♙</span> Gestión de usuarios</a>
        <a class="nav-link" href="perfil.php"><span class="nav-icon">◉</span> Mi perfil</a>
        <a class="nav-link" href="vehiculos.php"><span class="nav-icon">◈</span> Vehículos</a>

        <a class="nav-link" href="alquileres.php"><span class="nav-icon">▤</span> Alquileres</a>
        <a class="nav-link" href="facturas.php"><span class="nav-icon">▧</span> Facturas</a>
      </nav>
      <div class="sidebar-bottom">
        <a class="side-user" href="perfil.php" aria-label="Abrir mi perfil"><div class="initials"><?php if ($fotoDisponible): ?><img src="foto_admin.php" alt="Foto de perfil"><?php else: ?><?= escapar(strtoupper(substr($administrador['nombre'], 0, 1))) ?><?php endif; ?></div><div><strong><?= escapar($administrador['nombre']) ?></strong><small>Administrador</small></div></a>
        <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><button class="logout-button" type="submit">Cerrar sesión <span aria-hidden="true">↗</span></button></form>
      </div>
    </aside>
    <main class="dashboard-main">
      <header class="topbar"><div><span class="eyebrow">ALQUILEREXPRESS / ADMINISTRACIÓN</span><h1>Vista general</h1></div><span class="top-status"><span class="status-dot"></span> Panel interno</span></header>
      <section class="welcome-banner"><div><span class="welcome-top">RESUMEN DEL SISTEMA</span><h2>¡Bienvenido, <?= escapar($administrador['nombre']) ?>!</h2><p>Consultá los datos principales de AlquilerExpress desde un solo lugar.</p></div><div class="welcome-decoration" aria-hidden="true">AE</div></section>
      <?php if ($aviso): ?><div class="warning" role="status"><?= escapar($aviso) ?></div><?php endif; ?>
      <section aria-labelledby="resumen"><div class="section-head"><h2 id="resumen">Resumen de operaciones</h2><span>Datos de FastAPI</span></div>
        <div class="stats-grid">
        <?php foreach ($modulos as $modulo): ?>
          <article class="stat-card"><div class="stat-top"><span class="stat-icon"><?= escapar($modulo['letra']) ?></span><span class="stat-dash">↗</span></div><p class="stat-title"><?= escapar($modulo['titulo']) ?></p><div class="stat-value"><?= escapar($modulo['valor']) ?></div><p class="stat-note"><?= escapar($modulo['nota']) ?></p></article>
        <?php endforeach; ?>
        </div>
      </section>
      <section class="upcoming"><div><span class="eyebrow">SIGUIENTE ETAPA</span><h2>Gestión de vehículos</h2><p>Agregá, editá y consultá vehículos, registrá compras y controlá su disponibilidad desde el panel.</p></div><a class="upcoming-pill" href="vehiculos.php">Abrir vehículos →</a></section>
      <footer class="dashboard-footer">© 2026 AlquilerExpress · Panel administrativo</footer>
    </main>
  </div>
  <script src="assets/admin-mobile-nav.js?v=1" defer></script>
</body>
</html>
