<?php
declare(strict_types=1);

/*
 * AlquilerExpress | operaciones_vista
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Componentes comunes de las páginas de operaciones.
 */

// Elementos visuales compartidos por los módulos internos.
function encabezadoMovil(string $seccion = 'Administración'): void
{
    ?>
    <header class="mobile-admin-header" aria-label="Encabezado interno">
      <div class="mobile-admin-identity">
        <a href="<?= 'dashboard.php' ?>" aria-label="Inicio de AlquilerExpress"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"></a>
        <span><?= escapar($seccion) ?></span>
      </div>
      <button class="mobile-nav-open" type="button" aria-label="Abrir menú" aria-controls="admin-sidebar" aria-expanded="false" data-admin-menu-open>☰</button>
    </header>
    <button class="mobile-nav-backdrop" type="button" aria-label="Cerrar menú" data-admin-menu-backdrop hidden></button>
    <?php
}

function menuOperaciones(SesionAdministrador $sesion, string $activo): void
{
    $usuario = $sesion->datosAdministrador();
    $fotoDisponible = (new FotoAdministradorService())->existe((int)($usuario['id'] ?? 0));
    $items = [
        ['dashboard.php', '▦', 'Vista general'],
        ['gestion_usuarios.php', '♙', 'Gestión de usuarios'],
        ['perfil.php', '◉', 'Mi perfil'],
        ['vehiculos.php', '◈', 'Vehículos'],
        ['alquileres.php', '▤', 'Alquileres'],
        ['facturas.php', '▧', 'Facturas'],
    ];
    ?>
    <aside class="sidebar" id="admin-sidebar" aria-label="Menú de administración">
      <div class="sidebar-brand"><a href="dashboard.php"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"></a><button class="mobile-nav-close" type="button" aria-label="Cerrar menú" data-admin-menu-close>×</button></div>
      <span class="sidebar-label">PANEL DE CONTROL</span>
      <nav aria-label="Navegación administrativa">
        <?php foreach ($items as [$ruta, $icono, $nombre]): ?>
          <a class="nav-link<?= $activo === $ruta ? ' current' : '' ?>" href="<?= escapar($ruta) ?>" <?= $activo === $ruta ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><?= $icono ?></span><?= escapar($nombre) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar-bottom">
        <a class="side-user" href="perfil.php">
          <div class="initials"><?php if ($fotoDisponible): ?><img src="foto_admin.php" alt="Foto de perfil"><?php else: ?><?= escapar(strtoupper(substr((string)($usuario['nombre'] ?? 'A'), 0, 1))) ?><?php endif; ?></div>
          <div><strong><?= escapar((string)($usuario['nombre'] ?? 'Administrador')) ?></strong><small>Administrador</small></div>
        </a>
        <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><button class="logout-button" type="submit">Cerrar sesión <span aria-hidden="true">↗</span></button></form>
      </div>
    </aside>
    <?php
}

function dineroAE(float $cantidad): string
{
    return 'L ' . number_format($cantidad, 2, '.', ',');
}

function estadoAE(string $estado): string
{
    return [
        'confirmado' => 'Por entregar', 'activo' => 'Por entregar',
        'en_curso' => 'En curso', 'atrasado' => 'Atrasado',
        'devuelto' => 'Devuelto', 'no_presentado' => 'No presentado',
        'cancelado' => 'Cancelado', 'pagada' => 'Pagada',
        'pendiente' => 'Pendiente', 'parcial' => 'Pago parcial',
        'anulada' => 'Anulada',
    ][$estado] ?? ucfirst(str_replace('_', ' ', $estado));
}
