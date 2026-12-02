<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/comun.php';
require_once __DIR__ . '/includes/operaciones_vista.php';
$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$api = new ClienteApi();
$token = $sesion->tokenPersonal();
$error = '';
$mensaje = (string)($_SESSION['factura_mensaje'] ?? '');
unset($_SESSION['factura_mensaje']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$sesion->csrfValido((string)($_POST['csrf'] ?? ''))) throw new RuntimeException('El formulario expiró.');
        if (($_POST['accion'] ?? '') !== 'pago') throw new RuntimeException('Acción desconocida.');
        $id = (int)($_POST['id'] ?? 0);
        $monto = (float)($_POST['monto'] ?? 0);
        $metodo = (string)($_POST['metodo'] ?? '');
        if ($id < 1 || $monto <= 0) throw new RuntimeException('Datos de pago inválidos.');
        $api->personal('/pagos/', 'POST', $token, ['factura_id' => $id, 'monto' => $monto, 'metodo' => $metodo]);
        $_SESSION['factura_mensaje'] = 'Pago de demostración registrado correctamente.';
        header('Location: facturas.php?id=' . $id);
        exit;
    } catch (Throwable $ex) { $error = $ex->getMessage(); }
}
$facturas = $pagos = $alquileres = [];
try {
    $facturas = $api->personal('/facturas/', 'GET', $token);
    $pagos = $api->personal('/pagos/', 'GET', $token);
    $alquileres = $api->personal('/operaciones-alquileres/', 'GET', $token);
} catch (Throwable $ex) { $error = $error !== '' ? $error : $ex->getMessage(); }
$buscarAlquiler = (int)($_GET['alquiler'] ?? 0);
$id = (int)($_GET['id'] ?? 0);
if ($id === 0 && $buscarAlquiler > 0) {
    foreach ($facturas as $f) {
        if ((int)($f['alquiler_id'] ?? 0) === $buscarAlquiler) { $id = (int)$f['id']; break; }
    }
}
$factura = null;
foreach ($facturas as $f) { if ((int)($f['id'] ?? 0) === $id) { $factura = $f; break; } }
if ($id > 0 && $factura === null && $error === '') $error = 'La factura solicitada no existe.';
$alquiler = null;
if ($factura !== null) foreach ($alquileres as $a) {
    if ((int)($a['id'] ?? 0) === (int)($factura['alquiler_id'] ?? 0)) { $alquiler = $a; break; }
}
$pagosFactura = $factura === null ? [] : array_values(array_filter($pagos, static fn(array $p): bool => (int)($p['factura_id'] ?? 0) === (int)$factura['id']));
$montoPagado = round(array_sum(array_map(static fn(array $p): float => (float)($p['monto'] ?? 0), $pagosFactura)), 2);
$saldo = $factura !== null ? max(0, round((float)($factura['total'] ?? 0) - $montoPagado, 2)) : 0;
$estadoFactura = (string)($factura['estado_pago'] ?? 'pendiente');
$pendientes = count(array_filter($facturas, static fn(array $f): bool => in_array($f['estado_pago'] ?? 'pendiente', ['pendiente','parcial'], true)));
$pagadas = count(array_filter($facturas, static fn(array $f): bool => ($f['estado_pago'] ?? '') === 'pagada'));
$soloListado = $factura === null;
?><!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Facturas | AlquilerExpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/dashboard.css?v=7"><link rel="stylesheet" href="assets/admin-mobile.css?v=1"><link rel="stylesheet" href="assets/operaciones.css?v=3"></head>
<body class="dashboard-body"><div class="app-layout">
<?php encabezadoMovil(); menuOperaciones($sesion, 'facturas.php'); ?>
<main class="dashboard-main operaciones-main">
<header class="ops-header"><div><span class="eyebrow">ALQUILEREXPRESS / FACTURACIÓN</span><h1>Facturas</h1><p>Consultá los documentos generados por cada reserva, registrá pagos de prueba e imprimí los comprobantes.</p></div><span class="ops-header-tag">Comprobantes internos</span></header>
<?php if ($error): ?><div class="ops-alert error" role="alert"><?= escapar($error) ?></div><?php endif; ?>
<?php if ($mensaje): ?><div class="ops-alert ok" role="status"><?= escapar($mensaje) ?></div><?php endif; ?>
<?php if ($soloListado): ?>
<section class="ops-metrics"><article class="ops-metric"><span>Facturas emitidas</span><strong><?= count($facturas) ?></strong><small>Documentos conservados</small></article><article class="ops-metric"><span>Pendientes</span><strong><?= $pendientes ?></strong><small>Sin liquidar por completo</small></article><article class="ops-metric"><span>Pagadas</span><strong><?= $pagadas ?></strong><small>Pagos simulados</small></article></section>
<section class="ops-panel"><div class="ops-toolbar"><div><h2>Documentos registrados</h2><p class="ops-help">Las facturas se crean automáticamente junto a los alquileres y permanecen en el historial.</p></div><a class="ops-button secondary compact" href="alquileres.php?vista=crear">Crear alquiler</a></div>
<?php if (!$facturas): ?><div class="ops-empty">Todavía no hay facturas. Creá una reserva desde Alquileres para generar la primera.</div><?php endif; ?>
<div class="ops-doc-list">
<?php foreach (array_reverse($facturas) as $f): ?>
<article class="ops-doc-row"><div><strong><?= escapar((string)($f['numero'] ?? ('Factura #' . (int)$f['id']))) ?></strong><p><?= escapar((string)($f['cliente']['nombre'] ?? 'Cliente')) ?> · Alquiler #<?= (int)($f['alquiler_id'] ?? 0) ?> · <?= escapar((string)($f['fecha'] ?? '')) ?></p></div><div class="ops-doc-right"><span class="ops-pill <?= ($f['estado_pago'] ?? '') === 'pagada' ? 'done' : '' ?>"><?= escapar(estadoAE((string)($f['estado_pago'] ?? 'pendiente'))) ?></span><b><?= dineroAE((float)($f['total'] ?? 0)) ?></b><a class="ops-button secondary compact" href="facturas.php?id=<?= (int)$f['id'] ?>">Ver factura</a></div></article>
<?php endforeach; ?></div></section>
<?php else: ?>
<div class="ops-print-actions"><a href="facturas.php" class="ops-button secondary">Volver a facturas</a><button class="ops-button" type="button" onclick="window.print()">Imprimir / Guardar como PDF</button></div>
<section class="ops-invoice" id="comprobante" aria-label="Comprobante de alquiler">
<div class="ops-invoice-top"><div><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"><p class="ops-footnote" style="margin:5px 0 0">Alquiler de vehículos · Honduras</p></div><div><span class="ops-kicker">COMPROBANTE DE ALQUILER</span><h2><?= escapar((string)($factura['numero'] ?? 'Factura')) ?></h2><span class="ops-pill <?= $estadoFactura === 'pagada' ? 'done' : '' ?>"><?= escapar(estadoAE($estadoFactura)) ?></span></div></div>
<div class="ops-invoice-meta"><div><h3>Datos del cliente</h3><p><strong><?= escapar((string)($factura['cliente']['nombre'] ?? 'Sin nombre')) ?></strong></p><p><?= escapar((string)($factura['cliente']['correo'] ?? '')) ?></p><p>ID de cliente: <?= (int)($factura['cliente']['id'] ?? 0) ?></p></div><div><h3>Información de la reserva</h3><p><strong>Alquiler #<?= (int)($factura['alquiler_id'] ?? 0) ?></strong></p><p>Emisión: <?= escapar((string)($factura['fecha'] ?? '')) ?></p><?php if ($alquiler): ?><p>Entrega: <?= escapar((string)($alquiler['fecha_inicio'] ?? '')) ?></p><p>Devolución: <?= escapar((string)($alquiler['fecha_fin'] ?? '')) ?></p><p>Estado: <?= escapar(estadoAE((string)($alquiler['estado_visual'] ?? $alquiler['estado'] ?? ''))) ?></p><?php endif; ?></div></div>
<div class="ops-table-scroll"><table class="ops-table"><thead><tr><th>Descripción</th><th>Días de alquiler</th><th>Tarifa por día</th><th>Importe</th></tr></thead><tbody>
<?php foreach ($factura['detalle'] ?? [] as $linea): ?><tr><td data-label="Descripción"><?= escapar((string)($linea['concepto'] ?? 'Alquiler')) ?></td><td data-label="Días de alquiler"><?= escapar((string)($linea['cantidad'] ?? 1)) ?></td><td data-label="Tarifa por día"><?= dineroAE((float)($linea['precio_unitario'] ?? 0)) ?></td><td data-label="Importe"><?= dineroAE((float)($linea['importe'] ?? ((float)($linea['cantidad'] ?? 1) * (float)($linea['precio_unitario'] ?? 0)))) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<div class="ops-totals"><div><span>Subtotal</span><strong><?= dineroAE((float)($factura['subtotal'] ?? 0)) ?></strong></div><div><span>Impuesto</span><strong><?= dineroAE((float)($factura['impuesto'] ?? 0)) ?></strong></div><div class="total"><span>Total</span><span><?= dineroAE((float)($factura['total'] ?? 0)) ?></span></div><div><span>Pagos registrados</span><strong><?= dineroAE($montoPagado) ?></strong></div><div><span>Saldo según pagos</span><strong><?= dineroAE($saldo) ?></strong></div></div>
<?php if ($alquiler && !empty($alquiler['multas_total'])): ?><p class="ops-footnote">Multas del alquiler: <?= dineroAE((float)$alquiler['multas_total']) ?> (se administran aparte del total original de esta factura).</p><?php endif; ?>
<p class="ops-footnote">Documento de demostración académica. No constituye comprobante fiscal autorizado ni acredita una transacción bancaria. Los cobros registrados aquí son simulados.</p>
</section>
<section class="ops-panel ops-payment-box"><h2>Registro de pagos</h2><p class="ops-help">El sistema permite pagos parciales y evita exceder el monto de la factura. No realiza cobros reales.</p>
<?php if (!$pagosFactura): ?><div class="ops-empty">Esta factura todavía no tiene pagos registrados en el módulo.</div><?php else: ?><div class="ops-doc-list"><?php foreach ($pagosFactura as $p): ?><div class="ops-doc-row"><div><strong><?= dineroAE((float)$p['monto']) ?></strong><p><?= escapar((string)($p['fecha'] ?? '')) ?> · <?= escapar(str_replace('_',' ',(string)($p['metodo'] ?? ''))) ?></p></div><span class="ops-pill done">Simulado</span></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($saldo > 0.01 && !in_array($estadoFactura, ['pagada','anulada'], true)): ?>
<form method="post" class="ops-form" style="margin-top:20px"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><input type="hidden" name="accion" value="pago"><input type="hidden" name="id" value="<?= (int)$factura['id'] ?>"><div class="ops-fields"><label>Monto (L)<input type="number" name="monto" min="0.01" step="0.01" max="<?= escapar((string)$saldo) ?>" value="<?= escapar((string)$saldo) ?>" required></label><label>Método simulado<select name="metodo" required><option value="efectivo_simulado">Efectivo</option><option value="transferencia_simulada">Transferencia</option><option value="tarjeta_simulada">Tarjeta</option></select></label></div><button class="ops-button">Registrar pago simulado</button></form>
<?php else: ?><div class="ops-alert ok">Esta factura no admite nuevos pagos.</div><?php endif; ?></section>
<?php endif; ?>
<footer class="dashboard-footer">© 2026 AlquilerExpress · Facturación</footer></main></div><script src="assets/admin-mobile-nav.js?v=1" defer></script></body></html>
