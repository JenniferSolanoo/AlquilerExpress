<?php
declare(strict_types=1);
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
