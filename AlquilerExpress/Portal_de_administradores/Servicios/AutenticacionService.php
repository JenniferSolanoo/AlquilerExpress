<?php
declare(strict_types=1);

/*
 * AlquilerExpress | AutenticacionService
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Autenticación de administradores mediante el backend.
 */

class AutenticacionService
{
    public function __construct(private readonly ClienteApi $api)
    {
    }

    public function ingresar(string $correo, string $contrasena): Administrador
    {
        $correo = strtolower(trim($correo));
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $contrasena === '') {
            throw new InvalidArgumentException('Ingresá un correo válido y tu contraseña.');
        }

        $respuesta = $this->api->publicar('/login/', [
            'usuario' => $correo,
            'contrasena' => $contrasena,
        ]);

        $datos = $respuesta['datos'] ?? null;
        if (
            ($respuesta['autenticado'] ?? false) !== true
            || ($respuesta['tipo'] ?? '') !== 'usuario'
            || !is_array($datos)
            || ($datos['rol'] ?? '') !== 'admin'
            || ($datos['activo'] ?? true) !== true
        ) {
            throw new RuntimeException('Esta cuenta no tiene permisos de administración.');
        }

        if (empty($respuesta['token_acceso'])) {
            throw new RuntimeException('Reiniciá FastAPI para habilitar Alquileres y Facturas.');
        }
        $datos['token_acceso'] = $respuesta['token_acceso'];
        return Administrador::desdeRespuesta($datos);
    }
}
