<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->iniciar();
header('Location: ' . ($sesion->esAdministrador() ? 'dashboard.php' : 'login.php'));
exit;
