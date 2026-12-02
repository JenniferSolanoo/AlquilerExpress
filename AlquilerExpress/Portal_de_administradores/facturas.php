<?php
declare(strict_types=1);
/*
 * AlquilerExpress | facturas
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Consulta de facturas y registro de pagos.
 */

require_once __DIR__ . '/includes/comun.php';
require_once __DIR__ . '/includes/operaciones_vista.php';

/**
 * Resumen para el comprobante de demostración.
 * No modifica facturas ni pagos: las multas se cobran desde Alquileres.
 * Se excluyen las anuladas y se separan los pagos del alquiler y de las multas.
 */
function resumenCobroFactura(array $factura, ?array $alquiler, array $pagos): array
{
    $multas = array_values(array_filter($alquiler['multas'] ?? [],
        static fn(array $m): bool => empty($m['anulada'])));
    $multasTotal = round(array_sum(array_map(
        static fn(array $m): float => (float)($m['monto'] ?? 0), $multas)), 2);
    $multasCobradas = round(array_sum(array_map(
        static fn(array $m): float => !empty($m['pagada']) ? (float)($m['monto'] ?? 0) : 0.0,
        $multas)), 2);
    $pagosAlquiler = array_values(array_filter($pagos,
        static fn(array $p): bool => (int)($p['factura_id'] ?? 0) === (int)$factura['id']));
    $cobradoAlquiler = round(array_sum(array_map(
        static fn(array $p): float => (float)($p['monto'] ?? 0), $pagosAlquiler)), 2);
    $base = round((float)($factura['total'] ?? 0), 2);
    $saldoAlquiler = max(0.0, round($base - $cobradoAlquiler, 2));
    $saldoMultas = max(0.0, round($multasTotal - $multasCobradas, 2));
    $saldoGeneral = round($saldoAlquiler + $saldoMultas, 2);
    $totalGeneral = round($base + $multasTotal, 2);
    $cobradoGeneral = round($cobradoAlquiler + $multasCobradas, 2);
    $estado = ($factura['estado_pago'] ?? '') === 'anulada' ? 'anulada'
        : ($saldoGeneral < 0.01 ? 'pagada' : ($cobradoGeneral > 0 ? 'parcial' : 'pendiente'));
    return compact('multas', 'multasTotal', 'multasCobradas', 'pagosAlquiler',
        'cobradoAlquiler', 'base', 'saldoAlquiler', 'saldoMultas', 'saldoGeneral',
        'totalGeneral', 'cobradoGeneral', 'estado');
}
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
// El estado de la lista y el comprobante incluyen multas pendientes y cobradas.
$alquileresPorId = [];
foreach ($alquileres as $a) { $alquileresPorId[(int)($a['id'] ?? 0)] = $a; }
$resumenes = [];
foreach ($facturas as $f) {
    $resumenes[(int)$f['id']] = resumenCobroFactura(
        $f, $alquileresPorId[(int)($f['alquiler_id'] ?? 0)] ?? null, $pagos);
}
$resumen = $factura === null ? null : ($resumenes[(int)$factura['id']] ?? null);
$pagosFactura = $resumen['pagosAlquiler'] ?? [];
$montoPagado = (float)($resumen['cobradoAlquiler'] ?? 0);
$saldo = (float)($resumen['saldoAlquiler'] ?? 0); // El formulario /pagos/ solo cobra el alquiler original.
$estadoFactura = (string)($resumen['estado'] ?? 'pendiente');
$pendientes = count(array_filter($resumenes, static fn(array $r): bool => in_array($r['estado'], ['pendiente','parcial'], true)));
$pagadas = count(array_filter($resumenes, static fn(array $r): bool => $r['estado'] === 'pagada'));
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
<?php foreach (array_reverse($facturas) as $f): $r = $resumenes[(int)$f['id']]; ?>
<article class="ops-doc-row"><div><strong><?= escapar((string)($f['numero'] ?? ('Factura #' . (int)$f['id']))) ?></strong><p><?= escapar((string)($f['cliente']['nombre'] ?? 'Cliente')) ?> · Alquiler #<?= (int)($f['alquiler_id'] ?? 0) ?> · <?= escapar((string)($f['fecha'] ?? '')) ?></p><?php if ($r['multasTotal'] > 0): ?><p>Incluye <?= dineroAE($r['multasTotal']) ?> en multas</p><?php endif; ?></div><div class="ops-doc-right"><span class="ops-pill <?= $r['estado'] === 'pagada' ? 'done' : '' ?>"><?= escapar(estadoAE($r['estado'])) ?></span><b><?= dineroAE($r['totalGeneral']) ?></b><a class="ops-button secondary compact" href="facturas.php?id=<?= (int)$f['id'] ?>">Ver factura</a></div></article>
<?php endforeach; ?></div></section>
<?php else: ?>
<div class="ops-print-actions"><a href="facturas.php" class="ops-button secondary">Volver a facturas</a><button class="ops-button" type="button" onclick="window.print()">Imprimir / Guardar como PDF</button></div>
<section class="ops-invoice" id="comprobante" aria-label="Comprobante de alquiler">
<div class="ops-invoice-top"><div><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"><p class="ops-footnote" style="margin:5px 0 0">Alquiler de vehículos · Honduras</p></div><div><span class="ops-kicker">COMPROBANTE DE ALQUILER</span><h2><?= escapar((string)($factura['numero'] ?? 'Factura')) ?></h2><span class="ops-pill <?= $estadoFactura === 'pagada' ? 'done' : '' ?>"><?= escapar(estadoAE($estadoFactura)) ?></span></div></div>
<div class="ops-invoice-meta"><div><h3>Datos del cliente</h3><p><strong><?= escapar((string)($factura['cliente']['nombre'] ?? 'Sin nombre')) ?></strong></p><p><?= escapar((string)($factura['cliente']['correo'] ?? '')) ?></p><p>ID de cliente: <?= (int)($factura['cliente']['id'] ?? 0) ?></p></div><div><h3>Información de la reserva</h3><p><strong>Alquiler #<?= (int)($factura['alquiler_id'] ?? 0) ?></strong></p><p>Emisión: <?= escapar((string)($factura['fecha'] ?? '')) ?></p><?php if ($alquiler): ?><p>Entrega: <?= escapar((string)($alquiler['fecha_inicio'] ?? '')) ?></p><p>Devolución: <?= escapar((string)($alquiler['fecha_fin'] ?? '')) ?></p><p>Estado: <?= escapar(estadoAE((string)($alquiler['estado_visual'] ?? $alquiler['estado'] ?? ''))) ?></p><?php endif; ?></div></div>
<div class="ops-table-scroll"><table class="ops-table"><thead><tr><th>Descripción</th><th>Días de alquiler</th><th>Tarifa por día</th><th>Importe</th></tr></thead><tbody>
<?php foreach ($factura['detalle'] ?? [] as $linea): ?><tr><td data-label="Descripción"><?= escapar((string)($linea['concepto'] ?? 'Alquiler')) ?></td><td data-label="Días de alquiler"><?= escapar((string)($linea['cantidad'] ?? 1)) ?></td><td data-label="Tarifa por día"><?= dineroAE((float)($linea['precio_unitario'] ?? 0)) ?></td><td data-label="Importe"><?= dineroAE((float)($linea['importe'] ?? ((float)($linea['cantidad'] ?? 1) * (float)($linea['precio_unitario'] ?? 0)))) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if (!empty($resumen['multas'])): ?>
<h3 style="margin:24px 0 10px">Multas y cargos adicionales</h3>
<div class="ops-table-scroll"><table class="ops-table" aria-label="Multas relacionadas con este alquiler">
<thead><tr><th>Concepto</th><th>Fecha de registro</th><th>Importe</th><th>Estado de cobro</th></tr></thead><tbody>
<?php foreach ($resumen['multas'] as $m): ?>
<tr><td data-label="Concepto">Multa #<?= (int)($m['id'] ?? 0) ?> · <?= escapar((string)($m['motivo'] ?? 'Cargo adicional')) ?></td>
<td data-label="Fecha de registro"><?= escapar((string)($m['fecha'] ?? 'No indicada')) ?></td>
<td data-label="Importe"><?= dineroAE((float)($m['monto'] ?? 0)) ?></td>
<td data-label="Estado"><span class="ops-pill <?= !empty($m['pagada']) ? 'done' : '' ?>"><?= !empty($m['pagada']) ? 'Cobrada' : 'Pendiente' ?></span><?php if (!empty($m['pagada']) && !empty($m['fecha_pago'])): ?><small style="display:block;margin-top:4px"><?= escapar((string)$m['fecha_pago']) ?></small><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<div class="ops-totals">
<div><span>Subtotal de alquiler</span><strong><?= dineroAE((float)($factura['subtotal'] ?? 0)) ?></strong></div>
<div><span>Impuesto del alquiler</span><strong><?= dineroAE((float)($factura['impuesto'] ?? 0)) ?></strong></div>
<div><span>Total original del alquiler</span><strong><?= dineroAE($resumen['base']) ?></strong></div>
<div><span>Multas vigentes</span><strong><?= dineroAE($resumen['multasTotal']) ?></strong></div>
<div class="total"><span>Total con multas</span><span><?= dineroAE($resumen['totalGeneral']) ?></span></div>
<div><span>Pagos del alquiler</span><strong><?= dineroAE($resumen['cobradoAlquiler']) ?></strong></div>
<div><span>Multas cobradas</span><strong><?= dineroAE($resumen['multasCobradas']) ?></strong></div>
<div><span>Total cobrado</span><strong><?= dineroAE($resumen['cobradoGeneral']) ?></strong></div>
<div><span>Multas pendientes</span><strong><?= dineroAE($resumen['saldoMultas']) ?></strong></div>
<div class="total"><span>Saldo total pendiente</span><span><?= dineroAE($resumen['saldoGeneral']) ?></span></div>
</div>
<?php if (!empty($resumen['multas'])): ?><p class="ops-footnote">Las multas se detallan en este comprobante y se marcan como cobradas desde Alquileres. No se adiciona automáticamente un impuesto a las multas. Las anuladas no se incluyen.</p><?php endif; ?>
<p class="ops-footnote">Documento de demostración académica. No constituye comprobante fiscal autorizado ni acredita una transacción bancaria. Los cobros registrados aquí son simulados.</p>
</section>
<section class="ops-panel ops-payment-box"><h2>Pagos simulados del alquiler</h2><p class="ops-help">Este formulario registra únicamente pagos del alquiler original (saldo: <?= dineroAE($saldo) ?>). Las multas se cobran desde Alquileres y ya aparecen reflejadas en el comprobante superior, sin duplicar el pago.</p>
<?php if (!$pagosFactura): ?><div class="ops-empty">Todavía no hay pagos del alquiler registrados por este módulo.</div><?php else: ?><div class="ops-doc-list"><?php foreach ($pagosFactura as $p): ?><div class="ops-doc-row"><div><strong><?= dineroAE((float)$p['monto']) ?></strong><p><?= escapar((string)($p['fecha'] ?? '')) ?> · <?= escapar(str_replace('_',' ',(string)($p['metodo'] ?? ''))) ?></p></div><span class="ops-pill done">Simulado</span></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($saldo > 0.01 && !in_array((string)($factura['estado_pago'] ?? 'pendiente'), ['pagada','anulada'], true)): ?>
<form method="post" class="ops-form" style="margin-top:20px"><input type="hidden" name="csrf" value="<?= escapar($sesion->tokenCsrf()) ?>"><input type="hidden" name="accion" value="pago"><input type="hidden" name="id" value="<?= (int)$factura['id'] ?>"><div class="ops-fields"><label>Monto (L)<input type="number" name="monto" min="0.01" step="0.01" max="<?= escapar((string)$saldo) ?>" value="<?= escapar((string)$saldo) ?>" required></label><label>Método simulado<select name="metodo" required><option value="efectivo_simulado">Efectivo</option><option value="transferencia_simulada">Transferencia</option><option value="tarjeta_simulada">Tarjeta</option></select></label></div><button class="ops-button">Registrar pago simulado</button></form>
<?php else: ?><div class="ops-alert ok">No quedan pagos pendientes del alquiler por este formulario. Si hay multas pendientes, registrá su cobro desde Alquileres.</div><?php endif; ?></section>
<?php endif; ?>
<footer class="dashboard-footer">© 2026 AlquilerExpress · Facturación</footer></main></div><script src="assets/admin-mobile-nav.js?v=1" defer></script></body></html>
