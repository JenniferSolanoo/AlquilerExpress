<?php
declare(strict_types=1);

/*
 * AlquilerExpress | PerfilAdministradorController
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Validación y guardado de datos del perfil administrativo.
 */

class PerfilAdministradorController
{
    public function __construct(
        private readonly PerfilAdministradorService $servicio,
        private readonly SesionAdministrador $sesion
    ) {
    }

    // Resultado [mensaje, error] para los avisos del formulario.
    public function procesar(array $datos): array
    {
        if (!$this->sesion->csrfValido((string)($datos['csrf'] ?? ''))) {
            return ['mensaje' => '', 'error' => 'El formulario expiró. Recargá la página.'];
        }
        $id = (int)($this->sesion->datosAdministrador()['id'] ?? 0);
        if ($id <= 0) {
            return ['mensaje' => '', 'error' => 'No se encontró la sesión administrativa.'];
        }

        try {
            $accion = (string)($datos['accion'] ?? '');
            if ($accion === 'datos') {
                $administrador = $this->servicio->guardarDatos(
                    $id,
                    (string)($datos['nombre'] ?? ''),
                    (string)($datos['correo'] ?? ''),
                    (string)($datos['contrasena_actual'] ?? '')
                );
                $mensaje = 'Tus datos personales se actualizaron correctamente.';
            } elseif ($accion === 'contrasena') {
                $nueva = (string)($datos['contrasena_nueva'] ?? '');
                if ($nueva !== (string)($datos['confirmar_contrasena'] ?? '')) {
                    return ['mensaje' => '', 'error' => 'Las contraseñas nuevas no coinciden.'];
                }
                $administrador = $this->servicio->cambiarContrasena(
                    $id,
                    (string)($datos['contrasena_actual'] ?? ''),
                    $nueva
                );
                $mensaje = 'Contraseña actualizada correctamente.';
            } else {
                return ['mensaje' => '', 'error' => 'Acción no reconocida.'];
            }

            // Refresca el nombre y correo utilizados en el menú y el dashboard.
            $this->sesion->guardar($administrador);
            return ['mensaje' => $mensaje, 'error' => ''];
        } catch (InvalidArgumentException | RuntimeException $e) {
            return ['mensaje' => '', 'error' => $e->getMessage()];
        } catch (Throwable $e) {
            return ['mensaje' => '', 'error' => 'No fue posible actualizar el perfil. Revisá el servidor.'];
        }
    }
}
