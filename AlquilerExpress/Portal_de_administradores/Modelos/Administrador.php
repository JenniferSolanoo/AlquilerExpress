<?php
declare(strict_types=1);

/*
 * AlquilerExpress | Administrador
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Modelo de datos de la cuenta administrativa.
 */

class Administrador
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly string $correo,
        public readonly string $rol = 'admin',
        public readonly string $token = ''
    ) {
        if ($this->id <= 0 || $this->correo === '' || $this->rol !== 'admin') {
            throw new InvalidArgumentException('La cuenta no es un administrador válido.');
        }
    }

    public static function desdeRespuesta(array $datos): self
    {
        return new self(
            id: (int)($datos['id'] ?? 0),
            nombre: trim((string)($datos['nombre'] ?? 'Administrador')),
            correo: trim((string)($datos['correo'] ?? '')),
            rol: (string)($datos['rol'] ?? ''),
            token: (string)($datos['token_acceso'] ?? '')
        );
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'correo' => $this->correo,
            'rol' => $this->rol,
            'token' => $this->token,
        ];
    }
}
