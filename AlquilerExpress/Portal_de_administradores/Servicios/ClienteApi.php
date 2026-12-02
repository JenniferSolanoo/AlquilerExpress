<?php
declare(strict_types=1);

/*
 * AlquilerExpress | ClienteApi
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Cliente HTTP del portal PHP para consumir la API REST.
 */

class ClienteApi
{
    public function __construct(private readonly string $urlBase = API_URL)
    {
    }

    public function obtener(string $ruta): array
    {
        return $this->solicitar($ruta, 'GET');
    }

    public function publicar(string $ruta, array $datos): array
    {
        return $this->solicitar($ruta, 'POST', $datos);
    }

    public function actualizar(string $ruta, array $datos): array
    {
        return $this->solicitar($ruta, 'PUT', $datos);
    }

    public function eliminar(string $ruta): array
    {
        return $this->solicitar($ruta, 'DELETE');
    }

    public function personal(string $ruta, string $metodo, string $token, ?array $datos = null): array
    {
        if ($token === '' || strpbrk($token, "\r\n") !== false) {
            throw new InvalidArgumentException('La sesión administrativa expiró. Volvé a iniciar sesión.');
        }
        return $this->solicitar($ruta, strtoupper($metodo), $datos, ['Authorization: Bearer ' . $token]);
    }

    // La clave exclusiva solo viaja del servidor PHP a FastAPI, nunca en JS.
    public function publicarConClave(string $ruta, array $datos, string $clave): array
    {
        if (strpbrk($clave, "\r\n") !== false) {
            throw new InvalidArgumentException('La clave de autorización no es válida.');
        }
        return $this->solicitar($ruta, 'POST', $datos, [
            'X-Admin-Creation-Key: ' . $clave,
        ]);
    }

    // Token temporal emitido por FastAPI luego de verificar la clave independiente.
    // Se envía únicamente desde PHP, nunca al navegador.
    public function gestion(string $ruta, string $metodo, string $token, ?array $datos = null): array
    {
        if ($token === '' || strpbrk($token, "\r\n") !== false) {
            throw new InvalidArgumentException('La autorización de gestión no es válida.');
        }
        return $this->solicitar($ruta, $metodo, $datos, ['X-Admin-Gestion-Token: ' . $token]);
    }
    // Centraliza las solicitudes y el tratamiento de respuestas JSON.

    private function solicitar(string $ruta, string $metodo, ?array $datos = null, array $cabecerasExtra = []): array
    {
        $cabeceras = "Accept: application/json\r\nContent-Type: application/json\r\n";
        foreach ($cabecerasExtra as $cabecera) {
            $cabeceras .= $cabecera . "\r\n";
        }

        $opciones = [
            'http' => [
                'method' => $metodo,
                'header' => $cabeceras,
                'ignore_errors' => true,
                'timeout' => 6,
            ],
        ];

        if ($datos !== null) {
            $opciones['http']['content'] = json_encode($datos, JSON_THROW_ON_ERROR);
        }

        $contexto = stream_context_create($opciones);
        $respuesta = @file_get_contents(rtrim($this->urlBase, '/') . '/' . ltrim($ruta, '/'), false, $contexto);

        if ($respuesta === false) {
            throw new RuntimeException('No hay conexión con FastAPI. Revisá el puerto 8000.');
        }

        $codigo = 0;
        foreach ($http_response_header ?? [] as $encabezado) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $encabezado, $coincidencia)) {
                $codigo = (int)$coincidencia[1];
            }
        }

        $contenido = json_decode($respuesta, true);
        if (!is_array($contenido)) {
            throw new RuntimeException('FastAPI devolvió una respuesta inesperada.');
        }
        if ($codigo >= 400) {
            $detalle = $contenido['detail'] ?? 'Solicitud rechazada por el servidor.';
            if ($codigo === 404 && preg_match('~^/usuarios/\d+/perfil$~', $ruta) && $detalle === 'Not Found') {
                throw new RuntimeException('La API en el puerto 8000 no tiene habilitada la edición del perfil. Reiniciá FastAPI usando el backend incluido en este ZIP.');
            }
            throw new RuntimeException(is_string($detalle) ? $detalle : 'Solicitud rechazada por el servidor.');
        }
        return $contenido;
    }
}
