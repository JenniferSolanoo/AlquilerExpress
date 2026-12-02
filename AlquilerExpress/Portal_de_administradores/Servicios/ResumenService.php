<?php
declare(strict_types=1);

/*
 * AlquilerExpress | ResumenService
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Obtención de indicadores para el panel de control.
 */

class ResumenService
{
    public function __construct(private readonly ClienteApi $api, private readonly string $token = '')
    {
    }

    // Con esta colección definimos una sola vez los módulos del panel.
    public function obtenerResumen(): array
    {
        $modulos = [
            ['titulo' => 'Clientes registrados', 'ruta' => '/clientes/conteo', 'letra' => 'CL', 'nota' => 'Cuentas registradas'],
            ['titulo' => 'Vehículos', 'ruta' => '/vehiculos/', 'letra' => 'VH', 'nota' => 'Unidades en el catálogo'],
            ['titulo' => 'Alquileres', 'ruta' => '/alquileres/', 'letra' => 'AL', 'nota' => 'Reservas procesadas'],
            ['titulo' => 'Facturas', 'ruta' => '/facturas/', 'letra' => 'FC', 'nota' => 'Documentos generados'],
        ];

        $hayErrores = false;
        // Paradigma funcional: array_map transforma cada definición en una tarjeta con su valor.
        $tarjetas = array_map(function (array $modulo) use (&$hayErrores): array {
            try {
                $registros = in_array($modulo['ruta'], ['/alquileres/', '/facturas/'], true)
                    ? $this->api->personal($modulo['ruta'], 'GET', $this->token)
                    : $this->api->obtener($modulo['ruta']);
                $modulo['valor'] = isset($registros['total']) ? (string)$registros['total'] : (array_is_list($registros) ? (string)count($registros) : '—');
                if ($modulo['valor'] === '—') {
                    $hayErrores = true;
                }
            } catch (Throwable $e) {
                $modulo['valor'] = '—';
                $hayErrores = true;
            }
            return $modulo;
        }, $modulos);

        return [
            'tarjetas' => $tarjetas,
            'aviso' => $hayErrores ? 'No se pudieron cargar todos los datos. Comprobá que FastAPI esté encendido.' : '',
        ];
    }
}
