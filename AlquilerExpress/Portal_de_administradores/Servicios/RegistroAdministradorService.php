<?php
declare(strict_types=1);

/*
 * AlquilerExpress | RegistroAdministradorService
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Creación de cuentas administrativas.
 */

class RegistroAdministradorService
{
    public function __construct(private readonly ClienteApi $api)
    {
    }

    public function registrar(string $nombre, string $correo, string $contrasena, string $claveExclusiva): array
    {
        $nombre = trim($nombre);
        $correo = strtolower(trim($correo));

        if ($nombre === '' || strlen($nombre) > 160) {
            throw new InvalidArgumentException('Escribí un nombre válido (máximo 80 caracteres).');
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Ingresá un correo electrónico válido.');
        }
        if (strlen($contrasena) < 12) {
            throw new InvalidArgumentException('La contraseña del nuevo administrador debe tener al menos 12 caracteres.');
        }
        if ($claveExclusiva === '') {
            throw new InvalidArgumentException('Ingresá la clave exclusiva de autorización.');
        }

        return $this->api->publicarConClave('/usuarios/', [
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => $contrasena,
            'rol' => 'admin',
        ], $claveExclusiva);
    }
}
