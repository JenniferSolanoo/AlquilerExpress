<?php
declare(strict_types=1);
/*
 * AlquilerExpress | logout
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Cierre de sesión y salida del panel administrativo.
 */

require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->iniciar();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !$sesion->csrfValido((string)($_POST['csrf'] ?? ''))) {
    http_response_code(405);
    exit('Operación no permitida.');
}
$sesion->cerrar();
header('Location: login.php');
exit;
