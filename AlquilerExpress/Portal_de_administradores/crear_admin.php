<?php
declare(strict_types=1);
require_once __DIR__ . "/includes/comun.php";
$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header("Location: gestion_usuarios.php?tipo=administradores");
exit;
