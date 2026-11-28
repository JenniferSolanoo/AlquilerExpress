<?php
declare(strict_types=1);

class RegistroAdministradorController
{
    public function __construct(
        private readonly RegistroAdministradorService $servicio,
        private readonly SesionAdministrador $sesion
    ) {
    }

    public function procesar(array $formulario): string
    {
        if (!$this->sesion->csrfValido((string)($formulario['csrf'] ?? ''))) {
            return 'El formulario expiró. Actualizá la página e intentá nuevamente.';
        }
        $contrasena = (string)($formulario['contrasena'] ?? '');
        if ($contrasena !== (string)($formulario['confirmacion'] ?? '')) {
            return 'Las contraseñas del nuevo administrador no coinciden.';
        }
        try {
            $this->servicio->registrar(
                (string)($formulario['nombre'] ?? ''),
                (string)($formulario['correo'] ?? ''),
                $contrasena,
                (string)($formulario['clave_exclusiva'] ?? '')
            );
            return '';
        } catch (InvalidArgumentException | RuntimeException $e) {
            return $e->getMessage();
        } catch (Throwable $e) {
            return 'No se pudo crear el administrador. Revisá la conexión con FastAPI.';
        }
    }
}
