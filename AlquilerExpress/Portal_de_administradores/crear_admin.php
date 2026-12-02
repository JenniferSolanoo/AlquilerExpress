<?php
declare(strict_types=1);
/*
 * AlquilerExpress | crear_admin
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Acceso al formulario de registro de administradores.
 */

require_once __DIR__ . "/includes/comun.php";
$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header("Location: gestion_usuarios.php?tipo=administradores");
exit;
