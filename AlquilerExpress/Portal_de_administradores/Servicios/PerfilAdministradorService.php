<?php
declare(strict_types=1);

/*
 * AlquilerExpress | PerfilAdministradorService
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Consulta y actualización del perfil administrativo.
 */

class PerfilAdministradorService
{
    public function __construct(private readonly ClienteApi $api)
    {
    }

    public function guardarDatos(int $id, string $nombre, string $correo, string $contrasenaActual): Administrador
    {
        $nombre = trim($nombre);
        $correo = strtolower(trim($correo));
        $longitud = preg_match_all('/./u', $nombre);
        if ($longitud === false || $longitud < 2 || $longitud > 80) {
            throw new InvalidArgumentException('El nombre debe tener entre 2 y 80 caracteres.');
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
            throw new InvalidArgumentException('Ingresá un correo electrónico válido.');
        }
        if ($contrasenaActual === '') {
            throw new InvalidArgumentException('Ingresá tu contraseña actual para guardar cambios.');
        }

        $respuesta = $this->api->actualizar('/usuarios/' . $id . '/perfil', [
            'nombre' => $nombre,
            'correo' => $correo,
            'contrasena_actual' => $contrasenaActual,
        ]);
        return Administrador::desdeRespuesta($respuesta);
    }

    public function cambiarContrasena(int $id, string $actual, string $nueva): Administrador
    {
        if ($actual === '') {
            throw new InvalidArgumentException('Ingresá tu contraseña actual.');
        }
        if (strlen($nueva) < 12 || strlen($nueva) > 128) {
            throw new InvalidArgumentException('La contraseña nueva debe tener entre 12 y 128 caracteres.');
        }
        if (hash_equals($actual, $nueva)) {
            throw new InvalidArgumentException('La contraseña nueva debe ser distinta a la actual.');
        }
        $respuesta = $this->api->actualizar('/usuarios/' . $id . '/perfil', [
            'contrasena_actual' => $actual,
            'contrasena_nueva' => $nueva,
        ]);
        return Administrador::desdeRespuesta($respuesta);
    }
}
