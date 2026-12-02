<?php
declare(strict_types=1);
/*
 * AlquilerExpress | vehiculos
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Administración del inventario y las fotos de vehículos.
 */

require_once __DIR__ . '/includes/comun.php';

$sesion = new SesionAdministrador();
$sesion->exigirAdministrador();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$administrador = $sesion->datosAdministrador();
$fotoDisponible = (new FotoAdministradorService())->existe((int)($administrador['id'] ?? 0));
$api = new ClienteApi();
$error = '';
$mensaje = (string)($_SESSION['vehiculos_mensaje'] ?? '');
unset($_SESSION['vehiculos_mensaje']);

// Valores predeterminados para evitar inconsistencias al escribir los datos.
$modelosPorMarca = [
    'Toyota' => ['Corolla', 'Yaris', 'Camry', 'RAV4', 'Hilux', 'Fortuner', 'Prado', 'Land Cruiser', 'Hiace'],
    'Honda' => ['Civic', 'Accord', 'City', 'CR-V', 'HR-V', 'Pilot', 'Fit'],
    'Hyundai' => ['Accent', 'Elantra', 'Sonata', 'Tucson', 'Santa Fe', 'Creta', 'Grand i10', 'H-1'],
    'Kia' => ['Rio', 'Picanto', 'Cerato', 'K3', 'Sportage', 'Sorento', 'Seltos', 'Carnival'],
    'Nissan' => ['Versa', 'Sentra', 'Altima', 'Kicks', 'X-Trail', 'Frontier', 'Patrol', 'Urvan'],
    'Mitsubishi' => ['L200', 'Outlander', 'Montero', 'ASX', 'Xpander'],
    'Mazda' => ['Mazda 2', 'Mazda 3', 'Mazda 6', 'CX-3', 'CX-5', 'CX-30', 'CX-9'],
    'Ford' => ['Fiesta', 'Focus', 'Escape', 'Explorer', 'Ranger', 'Everest', 'Mustang'],
    'Chevrolet' => ['Spark', 'Aveo', 'Onix', 'Cruze', 'Tracker', 'Captiva', 'Colorado', 'Tahoe'],
    'Suzuki' => ['Swift', 'Baleno', 'Vitara', 'Grand Vitara', 'Jimny', 'Ertiga'],
    'Volkswagen' => ['Polo', 'Jetta', 'Virtus', 'T-Cross', 'Tiguan', 'Amarok'],
    'Isuzu' => ['D-Max', 'MU-X'],
    'Jeep' => ['Renegade', 'Compass', 'Wrangler', 'Grand Cherokee'],
    'BMW' => ['Serie 1', 'Serie 3', 'Serie 5', 'X1', 'X3', 'X5'],
    'Mercedes-Benz' => ['Clase A', 'Clase C', 'Clase E', 'GLA', 'GLC', 'Sprinter'],
    'Subaru' => ['Impreza', 'Forester', 'Outback', 'XV'],
    'Peugeot' => ['208', '301', '2008', '3008', '5008'],
    'Chistosos' => ['Brainrot', 'Muñeca', 'Random', 'Meme', 'Hotwheels'],
];
$marcas = array_keys($modelosPorMarca);
$categorias = ['Sedán', 'SUV', 'Pickup', 'Hatchback', 'Deportivo', 'Coupé', 'Van', 'Miniván', 'Microbús', '4x4'];
$ubicaciones = ['Tegucigalpa', 'Comayagüela'];
$capacidades = range(2, 18);
$anios = range(max((int)date('Y') + 1, 2027), 1950);

// Conserva en edición los valores que un vehículo anterior pudiera tener.
function opcionesFlota(array $valores, string $actual = '', string $placeholder = 'Seleccioná una opción'): string {
    if ($actual !== '' && !in_array($actual, array_map('strval', $valores), true)) {
        array_unshift($valores, $actual);
    }
    $resultado = '<option value="" disabled' . ($actual === '' ? ' selected' : '') . '>' . escapar($placeholder) . '</option>';
    foreach ($valores as $valor) {
        $texto = (string)$valor;
        $resultado .= '<option value="' . escapar($texto) . '"' . ($actual === $texto ? ' selected' : '') . '>' . escapar($texto) . '</option>';
    }
    return $resultado;
}

// Las fotografías se reciben en PHP y se sirven públicamente desde FastAPI.
// Solo se aceptan formatos de imagen rasterizados, nunca SVG ni scripts.
function guardarFotografia(?array $archivo): ?array
{
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($archivo['error'] ?? -1) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('No se pudo subir la fotografía. Intentá nuevamente.');
    }
    $rutaTemporal = (string)($archivo['tmp_name'] ?? '');
    $tamano = (int)($archivo['size'] ?? 0);
    if ($tamano < 1 || $tamano > 5 * 1024 * 1024 || !is_uploaded_file($rutaTemporal)) {
        throw new InvalidArgumentException('La fotografía debe ser válida y pesar como máximo 5 MB.');
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($rutaTemporal);
    $formatos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($rutaTemporal);
    if (!isset($formatos[$tipo]) || $info === false || ($info['mime'] ?? '') !== $tipo) {
        throw new InvalidArgumentException('Subí una fotografía JPG, PNG o WEBP.');
    }
    if ($info[0] > 6500 || $info[1] > 6500) {
        throw new InvalidArgumentException('La fotografía tiene una resolución demasiado grande.');
    }
    $directorio = dirname(__DIR__) . '/Archivos_de_apoyo/backend/app/media/vehiculos';
    if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear la carpeta de fotografías.');
    }
    $nombre = bin2hex(random_bytes(16)) . '.' . $formatos[$tipo];
    $destino = $directorio . '/' . $nombre;
    if (!move_uploaded_file($rutaTemporal, $destino)) {
        throw new RuntimeException('No se pudo guardar la fotografía. Revisá los permisos del proyecto.');
    }
    return [
        'ruta' => $destino,
        'url' => rtrim(API_URL, '/') . '/vehiculos/fotos/' . $nombre,
    ];
}

// Solo elimina fotografías generadas por este módulo, nunca enlaces externos.
function eliminarFotografiaPropia(string $url): void
{
    $prefijo = rtrim(API_URL, '/') . '/vehiculos/fotos/';
    if (!str_starts_with($url, $prefijo)) { return; }
    $nombre = substr($url, strlen($prefijo));
    if (!preg_match('/^[a-f0-9]{32}\\.(?:jpg|png|webp)$/', $nombre)) { return; }
    $ruta = dirname(__DIR__) . '/Archivos_de_apoyo/backend/app/media/vehiculos/' . $nombre;
    if (is_file($ruta)) { @unlink($ruta); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $archivoNuevo = null;
    try {
        if (!$sesion->csrfValido((string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('El formulario expiró. Actualizá la página.');
        }
        $accion = (string)($_POST['accion'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if ($accion === 'crear' || $accion === 'editar') {
            $marca = trim((string)($_POST['marca'] ?? ''));
            $modelo = trim((string)($_POST['modelo'] ?? ''));
            $categoria = trim((string)($_POST['categoria'] ?? ''));
            $ubicacion = trim((string)($_POST['ubicacion'] ?? ''));
            $descripcion = trim((string)($_POST['descripcion'] ?? ''));
            if ((function_exists('mb_strlen') ? mb_strlen($descripcion, 'UTF-8') : strlen($descripcion)) > 240) {
                throw new InvalidArgumentException('La descripción debe tener como máximo 240 caracteres.');
            }
            $anio = filter_var($_POST['anio'] ?? '', FILTER_VALIDATE_INT);
            $capacidad = filter_var($_POST['capacidad_personas'] ?? '', FILTER_VALIDATE_INT);
            $placa = strtoupper(preg_replace('/\s+/', '', trim((string)($_POST['placa'] ?? ''))));
            $estado = (string)($_POST['estado'] ?? 'disponible');
            $precio = filter_var((string)($_POST['precio_dia'] ?? ''), FILTER_VALIDATE_FLOAT);
            if (!preg_match('/^[A-Z0-9][A-Z0-9-]{2,15}$/', $placa)) {
                throw new InvalidArgumentException('Ingresá una placa válida de 3 a 16 caracteres, letras, números o guiones.');
            }
            if (!in_array($estado, ['disponible', 'alquilado', 'fuera_servicio'], true)) {
                throw new InvalidArgumentException('Seleccioná un estado de vehículo válido.');
            }
            if ($marca === '' || $modelo === '' || $categoria === '') {
                throw new InvalidArgumentException('Marca, modelo y categoría son obligatorios.');
            }
            if (strlen($marca) > 70 || strlen($modelo) > 70 || strlen($categoria) > 70) {
                throw new InvalidArgumentException('Hay campos con demasiado texto.');
            }
            if ($anio === false || $anio < 1950 || $anio > 2100) {
                throw new InvalidArgumentException('Ingresá un año válido entre 1950 y 2100.');
            }
            if ($capacidad === false || !in_array($capacidad, $capacidades, true)) {
                throw new InvalidArgumentException('Seleccioná una capacidad válida de 2 a 18 personas.');
            }
            if ($ubicacion === '') {
                throw new InvalidArgumentException('Seleccioná la ciudad donde está disponible el vehículo.');
            }
            if ($precio === false || $precio <= 0) {
                throw new InvalidArgumentException('El precio por día debe ser mayor que cero.');
            }
            $datos = [
                'placa' => $placa, 'marca' => $marca, 'modelo' => $modelo, 'anio' => $anio,
                'categoria' => $categoria, 'precio_dia' => $precio,
                'capacidad_personas' => $capacidad,
                'estado' => $estado, 'disponible' => $estado === 'disponible',
                'ubicacion' => $ubicacion, 'descripcion' => $descripcion,
            ];
            $actual = null;
            if ($accion === 'editar') {
                if ($id <= 0) { throw new InvalidArgumentException('Vehículo no válido.'); }
                $todos = $api->obtener('/vehiculos/');
                $actual = current(array_filter($todos, static fn(array $v): bool => (int)($v['id'] ?? 0) === $id));
                if (!$actual) { throw new InvalidArgumentException('No se encontró el vehículo.'); }
                $datos['imagen'] = (string)($actual['imagen'] ?? '');
                if (($_POST['quitar_foto'] ?? '') === '1') { $datos['imagen'] = ''; }
            } else {
                $datos['imagen'] = '';
            }
            $archivoNuevo = guardarFotografia($_FILES['fotografia'] ?? null);
            if ($archivoNuevo !== null) { $datos['imagen'] = $archivoNuevo['url']; }
            if ($accion === 'crear') {
                if ($estado === 'alquilado') {
                    throw new InvalidArgumentException('El estado Alquilado se asigna automáticamente al registrar un alquiler.');
                }
                if (($_POST['registrar_compra'] ?? '') === '1') {
                    $costo = filter_var($_POST['costo_unitario'] ?? '', FILTER_VALIDATE_FLOAT);
                    if ($costo === false || $costo < 0) {
                        throw new InvalidArgumentException('Ingresá un costo de adquisición válido.');
                    }
                    $datos['costo_unitario'] = $costo;
                    $datos['proveedor'] = trim((string)($_POST['proveedor'] ?? 'Proveedor general')) ?: 'Proveedor general';
                    $api->publicar('/compras/', $datos);
                    $mensaje = 'Compra y vehículo registrados con su placa única.';
                } else {
                    $api->publicar('/vehiculos/', $datos);
                    $mensaje = 'Vehículo agregado al catálogo correctamente.';
                }
            } else {
                $api->actualizar('/vehiculos/' . $id, $datos);
                if (($actual['imagen'] ?? '') !== $datos['imagen']) {
                    eliminarFotografiaPropia((string)($actual['imagen'] ?? ''));
                }
                $mensaje = 'Vehículo actualizado correctamente.';
            }
        } elseif ($accion === 'eliminar') {
            if ($id <= 0) { throw new InvalidArgumentException('Vehículo no válido.'); }
            $todos = $api->obtener('/vehiculos/');
            $actual = current(array_filter($todos, static fn(array $v): bool => (int)($v['id'] ?? 0) === $id));
            $api->eliminar('/vehiculos/' . $id);
            if ($actual) { eliminarFotografiaPropia((string)($actual['imagen'] ?? '')); }
            $mensaje = 'Vehículo eliminado correctamente.';
        } else {
            throw new InvalidArgumentException('Operación desconocida.');
        }
        $_SESSION['vehiculos_mensaje'] = $mensaje;
        header('Location: vehiculos.php?vista=catalogo', true, 303);
        exit;
    } catch (Throwable $ex) {
        if ($archivoNuevo !== null && is_file($archivoNuevo['ruta'])) {
            @unlink($archivoNuevo['ruta']);
        }
        $error = $ex->getMessage();
    }
}

$vehiculos = [];
try {
    $vehiculos = $api->obtener('/vehiculos/');
} catch (Throwable $ex) {
    $error = $error !== '' ? $error : $ex->getMessage();
}
$filtros = [
    'marca' => trim((string)($_GET['f_marca'] ?? '')),
    'categoria' => trim((string)($_GET['f_categoria'] ?? '')),
    'ubicacion' => trim((string)($_GET['f_ubicacion'] ?? '')),
    'capacidad_personas' => trim((string)($_GET['f_capacidad'] ?? '')),
];
$visibles = array_values(array_filter($vehiculos, static function (array $v) use ($filtros): bool {
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '' && (string)($v[$clave] ?? '') !== $valor) { return false; }
    }
    return true;
}));
$hayFiltros = count(array_filter($filtros, static fn($v) => $v !== '')) > 0;
$disponibles = count(array_filter($vehiculos, static fn(array $v): bool => (bool)($v['disponible'] ?? false)));
$alquilados = count(array_filter($vehiculos, static fn(array $v): bool => ($v['estado'] ?? '') === 'alquilado'));
$vistaActiva = (string)($_GET['vista'] ?? 'agregar');
if (!in_array($vistaActiva, ['agregar', 'catalogo'], true)) { $vistaActiva = 'agregar'; }
if ($error !== '' && $_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['accion'] ?? '') !== 'crear') {
    $vistaActiva = 'catalogo';
}
$csrf = $sesion->tokenCsrf();
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vehículos | AlquilerExpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/dashboard.css?v=7"><link rel="stylesheet" href="assets/admin-mobile.css?v=1"><link rel="stylesheet" href="assets/gestion-usuarios.css?v=1"><link rel="stylesheet" href="assets/vehiculos.css?v=13">
</head>
<body class="dashboard-body"><div class="app-layout">
<header class="mobile-admin-header"><div class="mobile-admin-identity"><a href="dashboard.php"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"></a><span>Administración</span></div><button class="mobile-nav-open" type="button" aria-label="Abrir menú" aria-controls="admin-sidebar" aria-expanded="false" data-admin-menu-open>☰</button></header>
<button class="mobile-nav-backdrop" type="button" aria-label="Cerrar menú" data-admin-menu-backdrop hidden></button>
<aside class="sidebar" id="admin-sidebar" aria-label="Menú de administración">
<div class="sidebar-brand"><img src="assets/AlquilerExpress_Logotipo.png" alt="AlquilerExpress"><button class="mobile-nav-close" type="button" aria-label="Cerrar menú" data-admin-menu-close>×</button></div>
<span class="sidebar-label">PANEL DE CONTROL</span><nav aria-label="Navegación administrativa">
<a class="nav-link" href="dashboard.php"><span class="nav-icon">▦</span> Vista general</a>
<a class="nav-link" href="gestion_usuarios.php"><span class="nav-icon">♙</span> Gestión de usuarios</a>

<a class="nav-link" href="perfil.php"><span class="nav-icon">◉</span> Mi perfil</a>
<a class="nav-link current" href="vehiculos.php?vista=catalogo"><span class="nav-icon">◈</span> Vehículos</a>

<a class="nav-link" href="alquileres.php"><span class="nav-icon">▤</span> Alquileres</a>
<a class="nav-link" href="facturas.php"><span class="nav-icon">▧</span> Facturas</a>
</nav><div class="sidebar-bottom"><a class="side-user" href="perfil.php"><div class="initials"><?php if ($fotoDisponible): ?><img src="foto_admin.php" alt="Foto de perfil"><?php else: ?><?= escapar(strtoupper(substr((string)($administrador['nombre'] ?? ''), 0, 1))) ?><?php endif; ?></div><div><strong><?= escapar((string)($administrador['nombre'] ?? 'Administrador')) ?></strong><small>Administrador</small></div></a>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><button class="logout-button" type="submit">Cerrar sesión <span>↗</span></button></form></div></aside>
<main class="dashboard-main gestion-main flota-main">
<header class="flota-heading"><div><span class="eyebrow">ALQUILEREXPRESS / INVENTARIO</span><h1>Gestión de vehículos</h1><p>Registrá vehículos o consultá tu catálogo desde secciones independientes.</p></div><span class="flota-heading-status"><span class="status-dot"></span> Inventario en línea</span></header>
<?php if ($error !== ''): ?><p class="gestion-alert gestion-error" role="alert"><?= escapar($error) ?></p><?php endif; ?>
<?php if ($mensaje !== ''): ?><p class="gestion-alert gestion-ok" role="status"><?= escapar($mensaje) ?></p><?php endif; ?>
<div class="flota-stats" aria-label="Resumen de inventario">
<div class="flota-stat"><div><span>Vehículos registrados</span><strong><?= count($vehiculos) ?></strong><small>Catálogo total</small></div></div>
<div class="flota-stat"><div><span>Vehículos disponibles</span><strong><?= $disponibles ?></strong><small>Listos para reservar</small></div></div>
<div class="flota-stat"><div><span>Vehículos alquilados</span><strong><?= $alquilados ?></strong><small>En uso actualmente</small></div></div>
</div>
<nav class="flota-view-nav" aria-label="Secciones de vehículos">
<a href="vehiculos.php?vista=agregar" class="flota-view-link <?= $vistaActiva === 'agregar' ? 'active' : '' ?>" <?= $vistaActiva === 'agregar' ? 'aria-current="page"' : '' ?>>Agregar vehículo</a>
<a href="vehiculos.php?vista=catalogo" class="flota-view-link <?= $vistaActiva === 'catalogo' ? 'active' : '' ?>" <?= $vistaActiva === 'catalogo' ? 'aria-current="page"' : '' ?>>Ver catálogo</a>
</nav>
<div class="flota-workspace">
<?php if ($vistaActiva === 'agregar'): ?>
<section class="flota-panel flota-editor" aria-labelledby="nuevo-vehiculo"><div class="flota-panel-title"><div><span class="flota-kicker">NUEVO REGISTRO</span><h2 id="nuevo-vehiculo">Agregar vehículo</h2><p>Completá la ficha del vehículo para incluirlo en el catálogo.</p></div></div>
<form method="post" enctype="multipart/form-data" class="flota-form" autocomplete="off"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="crear">
<div class="flota-form-section"><h3>Información principal</h3><div class="flota-fields">
<label>Marca<select name="marca" required><?= opcionesFlota($marcas, '', 'Seleccioná marca') ?></select></label>
<label>Modelo<select name="modelo" required data-initial-model=""><option value="" disabled selected>Primero seleccioná una marca</option></select></label>
<label>Año<select name="anio" required><?= opcionesFlota($anios, (string)date('Y'), 'Seleccioná año') ?></select></label>
<label>Categoría<select name="categoria" required><?= opcionesFlota($categorias, '', 'Seleccioná categoría') ?></select></label>
<label>Capacidad de pasajeros<select name="capacidad_personas" required><?= opcionesFlota($capacidades, '', 'Seleccioná cantidad') ?></select></label>
<label>Número de placa<input type="text" name="placa" minlength="3" maxlength="16" pattern="[A-Za-z0-9-]{3,16}" placeholder="Ej. HAA-1234" autocomplete="off" style="text-transform:uppercase" required></label>
</div><label class="flota-description-label">Descripción breve <span class="flota-optional">Opcional · hasta 240 caracteres</span><textarea name="descripcion" rows="3" maxlength="240" placeholder="Ej. Automático, aire acondicionado, Bluetooth y cámara de reversa."></textarea></label></div>
<div class="flota-form-section"><h3>Alquiler y disponibilidad</h3><div class="flota-fields">
<label>Precio por día <span class="flota-field-sub">(Lempiras)</span><input type="number" name="precio_dia" min="0.01" step="0.01" placeholder="Ej. 1200" required></label>
<label>Estado<select name="estado"><option value="disponible">Disponible para alquilar</option><option value="fuera_servicio">Fuera de servicio</option></select></label>
<label>Ciudad donde está el vehículo<select name="ubicacion" required><?= opcionesFlota($ubicaciones, 'Tegucigalpa') ?></select></label>
</div><p class="flota-location-note">Se registra un vehículo por placa. La recogida y devolución se determinan en cada alquiler.</p></div>
<div class="flota-form-section flota-purchase-section"><h3>Registro de compra <span class="flota-optional">Opcional</span></h3>
<label class="flota-purchase-toggle"><input type="checkbox" name="registrar_compra" value="1" data-purchase-toggle> Guardar también la adquisición de este vehículo</label>
<div class="flota-purchase-fields" data-purchase-fields hidden><div class="flota-fields">
<label>Costo de adquisición (L)<input type="number" name="costo_unitario" min="0" step="0.01" value="0" disabled></label>
<label>Proveedor<select name="proveedor" disabled><option value="Proveedor general">Proveedor general</option><option value="Concesionario">Concesionario</option><option value="Distribuidor autorizado">Distribuidor autorizado</option><option value="Importador">Importador</option><option value="Compra a particular">Compra a particular</option></select></label>
</div></div></div>
<div class="flota-form-section flota-upload-section"><h3>Fotografía del vehículo <span class="flota-optional">Opcional</span></h3>
<div class="flota-upload" data-photo-upload><div class="flota-upload-preview"><img alt="Vista previa de la fotografía" data-photo-preview hidden><span class="flota-upload-empty" data-photo-empty>Sin foto<small>Vista previa</small></span></div><div class="flota-upload-body"><strong>Elegí una foto desde tu equipo</strong><p>JPG, PNG o WEBP · Máximo 5 MB</p><label class="flota-file-button" for="foto-crear">Seleccionar fotografía</label><input type="file" id="foto-crear" name="fotografia" accept="image/jpeg,image/png,image/webp" data-photo-input><small data-photo-name>Ningún archivo seleccionado</small></div></div>
</div>
<button class="flota-submit" type="submit">Agregar vehículo</button>
<p class="flota-form-tip">Cada placa corresponde a un solo vehículo. No se registran existencias por modelo.</p>
</form></section>
<?php else: ?>
<section class="flota-panel flota-catalog" aria-labelledby="catalogo-vehicular"><div class="flota-panel-title flota-catalog-heading"><div><span class="flota-kicker">TU FLOTA</span><h2 id="catalogo-vehicular">Catálogo vehicular</h2><p>Consultá y administrá cada vehículo por su placa.</p></div><span class="flota-count"><?= count($visibles) ?> de <?= count($vehiculos) ?></span></div>
<form method="get" class="flota-search"><input type="hidden" name="vista" value="catalogo"><strong>Filtrar vehículos</strong>
<div class="flota-filters">
<label>Marca<select name="f_marca"><?= opcionesFlota(array_values(array_unique(array_filter(array_map(static fn(array $v): string => (string)($v['marca'] ?? ''), $vehiculos)))), $filtros['marca'], 'Todas') ?></select></label>
<label>Categoría<select name="f_categoria"><?= opcionesFlota(array_values(array_unique(array_filter(array_map(static fn(array $v): string => (string)($v['categoria'] ?? ''), $vehiculos)))), $filtros['categoria'], 'Todas') ?></select></label>
<label>Pasajeros<select name="f_capacidad"><?= opcionesFlota(array_values(array_unique(array_filter(array_map(static fn(array $v): string => (string)($v['capacidad_personas'] ?? ''), $vehiculos)))), $filtros['capacidad_personas'], 'Cualquier capacidad') ?></select></label>
<label>Ciudad<select name="f_ubicacion"><?= opcionesFlota(array_values(array_unique(array_filter(array_map(static fn(array $v): string => (string)($v['ubicacion'] ?? ''), $vehiculos)))), $filtros['ubicacion'], 'Todas') ?></select></label>
<div class="flota-filter-actions"><button type="submit">Aplicar filtros</button><?php if ($hayFiltros): ?><a href="vehiculos.php?vista=catalogo">Limpiar</a><?php endif; ?></div>
</div></form>
<?php if (!$visibles): ?><div class="flota-empty"><div class="flota-empty-icon" aria-hidden="true"><?= count($vehiculos) === 0 ? 'Inventario vacío' : 'Sin resultados' ?></div><h3><?= count($vehiculos) === 0 ? 'Tu catálogo comienza aquí' : 'No encontramos coincidencias' ?></h3><p><?= count($vehiculos) === 0 ? 'Usá la pestaña Agregar vehículo. Después de guardarlo, lo encontrarás aquí con su fotografía y placa.' : 'Probá con otra marca, categoría, capacidad o ciudad.' ?></p></div><?php endif; ?>
<div class="flota-card-list">
<?php foreach ($visibles as $v):
  $id = (int)($v['id'] ?? 0);
  $estadoVehiculo = (string)($v['estado'] ?? (($v['disponible'] ?? false) ? 'disponible' : 'fuera_servicio'));
  $estado = $estadoVehiculo === 'disponible';
  $etiquetaEstado = ['disponible' => 'Disponible', 'alquilado' => 'Alquilado', 'fuera_servicio' => 'Fuera de servicio'][$estadoVehiculo] ?? 'Fuera de servicio';
  $foto = (string)($v['imagen'] ?? '');
  $fotoValida = (bool)(filter_var($foto, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $foto));
?>
<article class="flota-card">
<div class="flota-card-main"><div class="flota-thumb"><?php if ($fotoValida): ?><img src="<?= escapar($foto) ?>" alt="<?= escapar((string)($v['marca'] ?? '') . ' ' . (string)($v['modelo'] ?? '')) ?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false;"><span class="flota-thumb-fallback" hidden>Sin foto</span><?php else: ?><span class="flota-thumb-fallback">Sin foto</span><?php endif; ?></div>
<div class="flota-card-meta"><div class="flota-card-first"><h3><?= escapar((string)($v['marca'] ?? '') . ' ' . (string)($v['modelo'] ?? '')) ?></h3><span class="gestion-state <?= $estado ? 'on' : 'off' ?>"><?= escapar($etiquetaEstado) ?></span></div><p><?= escapar((string)($v['anio'] ?? '')) ?> · <?= escapar((string)($v['categoria'] ?? '')) ?> · <?= escapar((string)($v['ubicacion'] ?? 'Tegucigalpa')) ?> · <?= isset($v['capacidad_personas']) ? ((int)$v['capacidad_personas'] . ' pasajeros') : 'Capacidad sin registrar' ?></p><?php if (trim((string)($v['descripcion'] ?? '')) !== ''): ?><p class="flota-description-text"><?= escapar((string)$v['descripcion']) ?></p><?php endif; ?><div class="flota-card-figures"><strong>L <?= number_format((float)($v['precio_dia'] ?? 0), 2) ?><small>/día</small></strong><span>Placa: <?= escapar((string)($v['placa'] ?? '') ?: 'Pendiente de registrar') ?></span></div></div></div>
<div class="flota-card-actions"><details class="flota-details"><summary>Editar vehículo</summary>
<form method="post" enctype="multipart/form-data" class="flota-form flota-edit" autocomplete="off"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?= $id ?>"><div class="flota-fields">
<label>Marca<select name="marca" required><?= opcionesFlota($marcas, (string)($v['marca'] ?? ''), 'Seleccioná marca') ?></select></label>
<label>Modelo<select name="modelo" required data-initial-model="<?= escapar((string)($v['modelo'] ?? '')) ?>"><option value="<?= escapar((string)($v['modelo'] ?? '')) ?>" selected><?= escapar((string)($v['modelo'] ?? 'Seleccioná modelo')) ?></option></select></label>
<label>Año<select name="anio" required><?= opcionesFlota($anios, (string)($v['anio'] ?? ''), 'Seleccioná año') ?></select></label>
<label>Categoría<select name="categoria" required><?= opcionesFlota($categorias, (string)($v['categoria'] ?? ''), 'Seleccioná categoría') ?></select></label>
<label>Capacidad de pasajeros<select name="capacidad_personas" required><?= opcionesFlota($capacidades, (string)($v['capacidad_personas'] ?? ''), 'Seleccioná cantidad') ?></select></label>
<label>Número de placa<input type="text" name="placa" value="<?= escapar((string)($v['placa'] ?? '')) ?>" minlength="3" maxlength="16" pattern="[A-Za-z0-9-]{3,16}" style="text-transform:uppercase" required></label>
<label>Precio por día (L)<input type="number" name="precio_dia" value="<?= escapar((string)($v['precio_dia'] ?? '')) ?>" step="0.01" min="0.01" required></label>
<label>Estado<select name="estado" <?= $estadoVehiculo === 'alquilado' ? 'disabled' : '' ?>><option value="disponible" <?= $estadoVehiculo === 'disponible' ? 'selected' : '' ?>>Disponible</option><option value="fuera_servicio" <?= $estadoVehiculo === 'fuera_servicio' ? 'selected' : '' ?>>Fuera de servicio</option><?php if ($estadoVehiculo === 'alquilado'): ?><option value="alquilado" selected>Alquilado (se libera al devolver)</option><?php endif; ?></select><?php if ($estadoVehiculo === 'alquilado'): ?><input type="hidden" name="estado" value="alquilado"><?php endif; ?></label>
<label>Ciudad donde está el vehículo<select name="ubicacion" required><?= opcionesFlota($ubicaciones, (string)($v['ubicacion'] ?? 'Tegucigalpa')) ?></select></label>
</div>
<label class="flota-description-label">Descripción breve <span class="flota-optional">Opcional · hasta 240 caracteres</span><textarea name="descripcion" rows="3" maxlength="240" placeholder="Ej. Automático, aire acondicionado, Bluetooth y cámara de reversa."><?= escapar((string)($v['descripcion'] ?? '')) ?></textarea></label>
<div class="flota-upload flota-upload-small" data-photo-upload><div class="flota-upload-preview"><?php if ($fotoValida): ?><img src="<?= escapar($foto) ?>" alt="Fotografía actual" data-photo-preview><span class="flota-upload-empty" data-photo-empty hidden>Sin foto</span><?php else: ?><img alt="Vista previa de fotografía" data-photo-preview hidden><span class="flota-upload-empty" data-photo-empty>Sin foto</span><?php endif; ?></div><div class="flota-upload-body"><strong>Fotografía del vehículo</strong><p>Dejá vacío para conservar la actual.</p><label class="flota-file-button" for="foto-editar-<?= $id ?>">Cambiar foto</label><input type="file" name="fotografia" id="foto-editar-<?= $id ?>" accept="image/jpeg,image/png,image/webp" data-photo-input><small data-photo-name>JPG, PNG o WEBP · Hasta 5 MB</small><?php if ($fotoValida): ?><label class="flota-remove-check"><input type="checkbox" name="quitar_foto" value="1" data-remove-photo> Quitar fotografía</label><?php endif; ?></div></div>
<button class="flota-submit" type="submit">Guardar cambios</button></form>
<form method="post" class="flota-delete" onsubmit="return confirm('¿Eliminar este vehículo? Esta acción no se puede deshacer.');"><input type="hidden" name="csrf" value="<?= escapar($csrf) ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $id ?>"><button type="submit">Eliminar vehículo</button></form>
</details></div>
</article><?php endforeach; ?>
</div></section>
<?php endif; ?>
</div>
<script type="application/json" id="flota-modelos-json"><?= json_encode($modelosPorMarca, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<footer class="dashboard-footer">© 2026 AlquilerExpress · Gestión de vehículos</footer>
</main></div><script src="assets/admin-mobile-nav.js?v=1" defer></script><script src="assets/vehiculos.js?v=12" defer></script>
</body></html>
