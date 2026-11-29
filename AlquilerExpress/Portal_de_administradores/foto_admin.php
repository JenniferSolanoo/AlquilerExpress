<?php
declare(strict_types=1);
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
