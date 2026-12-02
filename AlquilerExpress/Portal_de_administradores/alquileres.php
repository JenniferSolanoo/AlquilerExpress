<?php
declare(strict_types=1);
/*
 * AlquilerExpress | alquileres
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Vista y operaciones del módulo de alquileres.
 */

require_once __DIR__ . '/includes/comun.php';
require_once __DIR__ . '/includes/operaciones_vista.php';

$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$admin = $sesion->esAdministrador();
$api = new ClienteApi();
$token = $sesion->tokenPersonal();
$error = '';
$mensaje = (string)($_SESSION['ops_mensaje'] ?? '');
unset($_SESSION['ops_mensaje']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$sesion->csrfValido((string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('El formulario expiró. Actualizá la página.');
        }
        $accion = (string)($_POST['accion'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        $ruta = '/operaciones-alquileres/' . $id;
        $nota = ['observacion' => trim((string)($_POST['observacion'] ?? ''))];
        if (trim((string)($_POST['fecha_real'] ?? '')) !== '') {
            $nota['fecha_real'] = trim((string)$_POST['fecha_real']);
        }
        switch ($accion) {
            case 'crear':
                if (!$admin) throw new RuntimeException('Solo el administrador puede crear alquileres.');
                $desde = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($_POST['fecha_inicio'] ?? ''));
                $hasta = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($_POST['fecha_fin'] ?? ''));
                if (!$desde || !$hasta || $desde >= $hasta) throw new RuntimeException('La devolución debe ser posterior al inicio.');
                $api->personal('/operaciones-alquileres/', 'POST', $token, [
                    'cliente_id' => (int)($_POST['cliente_id'] ?? 0),
                    'vehiculo_id' => (int)($_POST['vehiculo_id'] ?? 0),
                    'fecha_inicio' => $desde->format('Y-m-d'),
                    'fecha_fin' => $hasta->format('Y-m-d'),
                    'dias' => (int)$desde->diff($hasta)->days,
                    'tasa_impuesto' => .15,
                ]);
                $mensaje = 'Reserva y factura registradas. La entrega queda pendiente.';
                break;
            case 'editar':
                if (!$admin || $id < 1) throw new RuntimeException('Operación no autorizada.');
                $api->personal($ruta, 'PATCH', $token, [
                    'fecha_inicio' => trim((string)($_POST['fecha_inicio'] ?? '')),
                    'fecha_fin' => trim((string)($_POST['fecha_fin'] ?? '')),
                    'observacion' => $nota['observacion'],
                ]);
                $mensaje = 'Reserva y factura actualizadas.';
                break;
            case 'entregar': case 'devolver': case 'no-presentado':
                if ($id < 1) throw new RuntimeException('Alquiler inválido.');
                $api->personal($ruta . '/' . $accion, 'POST', $token, $nota);
                $mensaje = 'Movimiento registrado. El historial se conservó.';
                break;
            case 'cancelar':
                if (!$admin || $id < 1) throw new RuntimeException('Operación no autorizada.');
                $api->personal($ruta . '/cancelar', 'POST', $token, $nota);
                $mensaje = 'Reserva cancelada. El vehículo quedó disponible.';
                break;
            case 'multa': case 'reembolso':
                if (!$admin || $id < 1) throw new RuntimeException('Operación no autorizada.');
                $api->personal($ruta . ($accion === 'multa' ? '/multas' : '/reembolsos'), 'POST', $token, [
                    'monto' => (float)($_POST['monto'] ?? 0),
                    'motivo' => trim((string)($_POST['motivo'] ?? '')),
                ]);
                $mensaje = $accion === 'multa' ? 'Multa registrada.' : 'Reembolso de demostración registrado.';
                break;
            case 'pagar_multa': case 'anular_multa':
                if ($id < 1 || ($accion === 'anular_multa' && !$admin)) throw new RuntimeException('Operación no autorizada.');
                $multaId = (int)($_POST['multa_id'] ?? 0);
                $api->personal($ruta . '/multas/' . $multaId . '/' . ($accion === 'pagar_multa' ? 'pagar' : 'anular'), 'POST', $token, []);
                $mensaje = $accion === 'pagar_multa' ? 'Pago de multa registrado.' : 'Multa anulada.';
                break;
            case 'politica':
                if (!$admin) throw new RuntimeException('Operación no autorizada.');
                $api->personal('/operaciones-alquileres/politica', 'PUT', $token, [
                    'porcentaje_multa_dia' => (float)($_POST['porcentaje_multa_dia'] ?? 0),
                ]);
                $mensaje = 'Política de multas actualizada.';
                break;
            default: throw new RuntimeException('Acción desconocida.');
        }
        $_SESSION['ops_mensaje'] = $mensaje;
        header('Location: alquileres.php?vista=listado' . ($id > 0 ? '&detalle=' . $id : ''));
        exit;
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$alquileres = $clientes = $vehiculos = [];
$politica = ['porcentaje_multa_dia' => 0];
$detalle = null;
try {
    $alquileres = $api->personal('/operaciones-alquileres/', 'GET', $token);
    $politica = $api->personal('/operaciones-alquileres/politica', 'GET', $token);
    if ($admin) {
        $catalogos = $api->personal('/operaciones-alquileres/catalogos', 'GET', $token);
        $clientes = $catalogos['clientes'] ?? [];
        $vehiculos = $catalogos['vehiculos'] ?? [];
    }
    if ((int)($_GET['detalle'] ?? 0) > 0) {
        $detalle = $api->personal('/operaciones-alquileres/' . (int)$_GET['detalle'], 'GET', $token);
    }
} catch (Throwable $ex) {
    $error = $error !== '' ? $error : $ex->getMessage();
}
$filtro = trim((string)($_GET['estado'] ?? ''));
$vista = $admin && ($_GET['vista'] ?? '') === 'crear' ? 'crear' : 'listado';
$visibles = array_values(array_filter($alquileres, static fn(array $a): bool => $filtro === '' || ($a['estado_visual'] ?? $a['estado'] ?? '') === $filtro));
$pendientes = count(array_filter($alquileres, static fn(array $a): bool => in_array($a['estado'] ?? '', ['confirmado', 'activo'], true)));
$enCurso = count(array_filter($alquileres, static fn(array $a): bool => ($a['estado_visual'] ?? '') === 'en_curso'));
$atrasados = count(array_filter($alquileres, static fn(array $a): bool => ($a['estado_visual'] ?? '') === 'atrasado'));
$csrf = $sesion->tokenCsrf();
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Alquileres | AlquilerExpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/dashboard.css?v=7"><link rel="stylesheet" href="assets/admin-mobile.css?v=1"><link rel="stylesheet" href="assets/operaciones.css?v=3">
</head>
<body class="dashboard-body"><div class="app-layout">
<?php encabezadoMovil('Administración'); menuOperaciones($sesion, 'alquileres.php'); ?>
<main class="dashboard-main operaciones-main">
<header class="ops-header"><div><span class="eyebrow">ALQUILEREXPRESS / OPERACIONES</span><h1>Gestión de alquileres</h1><p>Reservas, entregas, devoluciones e incidencias en un solo lugar.</p></div><span class="ops-header-tag">Registro de movimientos</span></header>
<?php if ($error): ?><div class="ops-alert error" role="alert"><?= escapar($error) ?></div><?php endif; ?>
<?php if ($mensaje): ?><div class="ops-alert ok" role="status"><?= escapar($mensaje) ?></div><?php endif; ?>
<section class="ops-metrics" aria-label="Resumen de alquileres">
<article class="ops-metric"><span>Por entregar</span><strong><?= $pendientes ?></strong><small>Reservas confirmadas</small></article>
<article class="ops-metric"><span>En curso</span><strong><?= $enCurso ?></strong><small>Vehículos entregados</small></article>
<article class="ops-metric"><span>Atrasados</span><strong><?= $atrasados ?></strong><small>Pendientes de devolución</small></article>
</section>
<?php if ($admin): ?><nav class="ops-tabs" aria-label="Secciones de alquileres"><a href="alquileres.php?vista=listado" <?= $vista === 'listado' ? 'aria-current="page"' : '' ?>>Alquileres registrados</a><a href="alquileres.php?vista=crear" <?= $vista === 'crear' ? 'aria-current="page"' : '' ?>>Nuevo alquiler</a></nav><?php endif; ?>
<?php if ($vista === 'crear'): ?>
<section class="ops-panel"><h2>Crear una reserva</h2><p class="ops-help">Cada vehículo tiene una placa única. El automóvil se reserva al confirmar y su factura se genera automáticamente.</p>
<form method="post" class="ops-form">
<input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="crear">
<div class="ops-fields"><label>Cliente<select name="cliente_id" required><option value="">Seleccioná un cliente</option><?php foreach ($clientes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= escapar(trim(($c['nombre'] ?? '') . ' ' . ($c['apellido'] ?? ''))) ?></option><?php endforeach; ?></select></label>
<label>Vehículo disponible<select name="vehiculo_id" required><option value="">Seleccioná un vehículo</option><?php foreach ($vehiculos as $v): if (empty($v['disponible'])) continue; ?><option value="<?= (int)$v['id'] ?>"><?= escapar(trim(($v['marca'] ?? '') . ' ' . ($v['modelo'] ?? ''))) ?><?= !empty($v['capacidad_personas']) ? ' · Capacidad: ' . (int)$v['capacidad_personas'] . ' pasajeros' : '' ?> · <?= dineroAE((float)($v['precio_dia'] ?? 0)) ?>/día</option><?php endforeach; ?></select></label>
<label>Fecha de entrega programada<input type="date" name="fecha_inicio" required></label>
<label>Fecha de devolución programada<input type="date" name="fecha_fin" required></label></div>
<button class="ops-button" type="submit">Guardar alquiler y generar factura</button></form></section>
<section class="ops-panel"><h2>Política de multa por atraso</h2><p class="ops-help">El porcentaje es aplicado por día calendario de atraso. En 0% se registra el atraso, pero no se genera una multa automática.</p>
<form method="post" class="ops-form"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="politica"><div class="ops-fields"><label>Porcentaje diario (%)<input type="number" name="porcentaje_multa_dia" min="0" max="100" step="0.5" value="<?= escapar((string)($politica['porcentaje_multa_dia'] ?? 0)) ?>" required></label></div><button type="submit" class="ops-button secondary">Guardar política</button></form>
</section>
<?php else: ?>
<section class="ops-panel"><div class="ops-toolbar"><div><h2>Alquileres registrados</h2><p class="ops-help"><?= count($visibles) ?> registros visibles de <?= count($alquileres) ?>.</p></div>
<form class="ops-filter" method="get"><label for="estado">Estado</label><select id="estado" name="estado" onchange="this.form.submit()"><option value="">Todos</option><?php foreach (['confirmado','en_curso','atrasado','devuelto','no_presentado','cancelado'] as $option): ?><option value="<?= escapar($option) ?>" <?= $filtro === $option ? 'selected' : '' ?>><?= escapar(estadoAE($option)) ?></option><?php endforeach; ?></select></form></div>
<?php if (!$visibles): ?><div class="ops-empty">No hay alquileres con este filtro.</div><?php endif; ?>
<div class="ops-list">
<?php foreach ($visibles as $alquiler): $id = (int)($alquiler['id'] ?? 0); $estado = (string)($alquiler['estado'] ?? ''); $visual = (string)($alquiler['estado_visual'] ?? $estado); $pendiente = in_array($estado, ['confirmado','activo'], true); ?>
<article class="ops-rental"><div class="ops-rental-top"><div><span class="ops-kicker">ALQUILER #<?= $id ?></span><h3><?= escapar((string)($alquiler['vehiculo_nombre'] ?? 'Vehículo')) ?></h3><p class="ops-subtitle">Placa <?= escapar((string)($alquiler['vehiculo_placa'] ?? 'Sin registrar')) ?> · <?= escapar((string)($alquiler['cliente_nombre'] ?? 'Cliente')) ?></p></div><span class="ops-pill <?= $visual === 'atrasado' ? 'warn' : (in_array($visual, ['devuelto','cancelado'], true) ? 'done' : '') ?>"><?= escapar(estadoAE($visual)) ?></span></div>
<dl class="ops-facts"><div><dt>Entrega programada</dt><dd><?= escapar(substr((string)($alquiler['fecha_inicio'] ?? ''),0,10)) ?></dd></div><div><dt>Devolución programada</dt><dd><?= escapar(substr((string)($alquiler['fecha_fin'] ?? ''),0,10)) ?></dd></div><div><dt>Total de alquiler</dt><dd><?= dineroAE((float)($alquiler['total'] ?? 0)) ?></dd></div><div><dt>Multas pendientes</dt><dd><?= dineroAE((float)($alquiler['multas_pendientes'] ?? 0)) ?></dd></div></dl>
<div class="ops-rental-actions"><a class="ops-button secondary compact" href="alquileres.php?vista=listado&detalle=<?= $id ?>#historial">Ver historial</a>
<?php if ($admin): ?><a class="ops-button secondary compact" href="facturas.php?alquiler=<?= $id ?>">Ver factura</a><?php endif; ?>
<?php if ($pendiente): ?>
<details class="ops-action"><summary>Registrar entrega</summary><form method="post" class="ops-form"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="entregar"><label>Fecha real (opcional)<input type="datetime-local" name="fecha_real"></label><label>Observaciones<input name="observacion" maxlength="500" placeholder="Combustible, llaves, estado del automóvil"></label><button class="ops-button compact">Confirmar entrega</button></form></details>
<details class="ops-action"><summary>Marcar no presentado</summary><form method="post" class="ops-form" onsubmit="return confirm('¿Confirmar que el cliente no se presentó?');"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="no-presentado"><label>Motivo de la incidencia<input name="observacion" required maxlength="500" placeholder="Motivo documentado"></label><button class="ops-button danger compact">Guardar incidencia</button></form></details>
<?php if ($admin): ?>
<details class="ops-action"><summary>Editar fechas</summary><form method="post" class="ops-form"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="editar"><div class="ops-fields"><label>Inicio<input type="date" name="fecha_inicio" value="<?= escapar(substr((string)($alquiler['fecha_inicio'] ?? ''),0,10)) ?>" required></label><label>Fin<input type="date" name="fecha_fin" value="<?= escapar(substr((string)($alquiler['fecha_fin'] ?? ''),0,10)) ?>" required></label></div><label>Nota<input name="observacion" maxlength="500" value="<?= escapar((string)($alquiler['observacion'] ?? '')) ?>"></label><button class="ops-button compact">Guardar cambios</button></form></details>
<details class="ops-action"><summary>Cancelar reserva</summary><form method="post" class="ops-form" onsubmit="return confirm('La reserva se cancelará sin eliminar el historial.');"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="cancelar"><label>Motivo<input name="observacion" required maxlength="500"></label><button class="ops-button danger compact">Confirmar cancelación</button></form></details><?php endif; ?>
<?php elseif (in_array($estado, ['en_curso','atrasado'], true)): ?>
<details class="ops-action"><summary>Registrar devolución</summary><form method="post" class="ops-form" onsubmit="return confirm('¿Confirmar la devolución del vehículo?');"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="devolver"><label>Fecha real (opcional)<input type="datetime-local" name="fecha_real"></label><label>Observaciones<input name="observacion" maxlength="500" placeholder="Combustible, kilometraje o daños"></label><button class="ops-button compact">Confirmar devolución</button></form></details>
<?php endif; ?>
<?php if ($admin && $estado !== 'cancelado'): ?><details class="ops-action"><summary>Agregar multa manual</summary><form method="post" class="ops-form"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="multa"><div class="ops-fields"><label>Monto (L)<input type="number" name="monto" step="0.01" min="0.01" required></label><label>Justificación<input name="motivo" maxlength="300" minlength="5" required></label></div><button class="ops-button compact">Registrar multa</button></form></details><?php endif; ?>
<?php if ($admin && $estado === 'devuelto' && ($alquiler['tipo_devolucion'] ?? '') === 'anticipada'): ?><details class="ops-action"><summary>Reembolso autorizado</summary><form method="post" class="ops-form"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="reembolso"><div class="ops-fields"><label>Monto (L)<input type="number" name="monto" step="0.01" min="0.01" required></label><label>Justificación<input name="motivo" minlength="5" maxlength="300" required></label></div><button class="ops-button compact">Registrar reembolso simulado</button></form></details><?php endif; ?>
</div>
<?php foreach ($alquiler['multas'] ?? [] as $multa): if (!empty($multa['anulada'])) continue; ?>
<div class="ops-fine"><div class="ops-fine-text"><strong>Multa #<?= (int)$multa['id'] ?> · <?= dineroAE((float)($multa['monto'] ?? 0)) ?></strong><small><?= escapar((string)($multa['motivo'] ?? '')) ?></small></div>
<?php if (!empty($multa['pagada'])): ?><span class="ops-pill done">Pagada</span><?php else: ?>
<form method="post"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="multa_id" value="<?= (int)$multa['id'] ?>"><input type="hidden" name="accion" value="pagar_multa"><button class="ops-button compact">Registrar pago</button></form>
<?php if ($admin): ?><form method="post"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="multa_id" value="<?= (int)$multa['id'] ?>"><input type="hidden" name="accion" value="anular_multa"><button class="ops-button danger compact">Anular</button></form><?php endif; ?><?php endif; ?></div>
<?php endforeach; ?></article><?php endforeach; ?></div></section>
<?php if ($detalle): ?><section class="ops-panel" id="historial"><div class="ops-toolbar"><div><h2>Historial del alquiler #<?= (int)$detalle['id'] ?></h2><p class="ops-help">Acciones registradas con fecha y responsable.</p></div><a href="alquileres.php?vista=listado" class="ops-button secondary compact">Cerrar historial</a></div>
<div class="ops-history"><?php foreach (array_reverse($detalle['historial'] ?? []) as $evento): ?><div class="ops-history-item"><b><?= escapar(ucfirst(str_replace('_',' ',(string)($evento['accion'] ?? '')))) ?></b><span><?= escapar((string)($evento['fecha'] ?? '')) ?> · <?= escapar((string)($evento['actor_nombre'] ?? '')) ?> (<?= escapar((string)($evento['actor_rol'] ?? '')) ?>)</span><small><?= escapar(json_encode($evento['detalle'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '') ?></small></div><?php endforeach; ?><?php if (empty($detalle['historial'])): ?><div class="ops-empty">Esta reserva no tiene movimientos registrados todavía.</div><?php endif; ?></div></section><?php endif; ?>
<?php endif; ?>
<footer class="dashboard-footer">© 2026 AlquilerExpress · Gestión de alquileres</footer>
</main></div><script src="assets/admin-mobile-nav.js?v=1" defer></script></body></html>
