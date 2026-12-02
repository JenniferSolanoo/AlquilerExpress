<?php
declare(strict_types=1);
/*
 * AlquilerExpress | foto_admin
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Entrega protegida de fotografías de administradores.
 */

require_once __DIR__ . '/includes/comun.php';
$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
$id = (int)($sesion->datosAdministrador()['id'] ?? 0);
$foto = (new FotoAdministradorService())->obtener($id);
if ($foto === null) {
    http_response_code(404);
    header('Cache-Control: private, no-store');
    exit;
}
header('Content-Type: ' . $foto['mime']);
header('Content-Length: ' . strlen($foto['bytes']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $foto['bytes'];
