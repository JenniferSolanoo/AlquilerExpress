<?php
declare(strict_types=1);

class LoginController
{
    public function __construct(
        private readonly AutenticacionService $autenticacion,
        private readonly SesionAdministrador $sesion
    ) {
    }

    // Devuelve un mensaje de error, o una cadena vacía si pudo iniciar sesión.
    public function procesar(array $formulario): string
    {
        if (!$this->sesion->csrfValido((string)($formulario['csrf'] ?? ''))) {
            return 'La sesión del formulario expiró. Actualizá la página.';
        }
        try {
            $administrador = $this->autenticacion->ingresar(
                (string)($formulario['correo'] ?? ''),
                (string)($formulario['contrasena'] ?? '')
            );
            $this->sesion->guardar($administrador);
            return '';
        } catch (InvalidArgumentException | RuntimeException $e) {
            return $e->getMessage();
        } catch (Throwable $e) {
            return 'No se pudo completar el inicio de sesión.';
        }
    }
}
