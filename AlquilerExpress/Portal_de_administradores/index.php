<?php
declare(strict_types=1);
/*
 * AlquilerExpress | index
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Redirección inicial del portal administrativo.
 */

require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->iniciar();
header('Location: ' . ($sesion->esAdministrador() ? 'dashboard.php' : 'login.php'));
exit;
