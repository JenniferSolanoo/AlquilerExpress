<?php
declare(strict_types=1);

/*
 * AlquilerExpress | FotoAdministradorService
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Almacenamiento y consulta de fotografías administrativas.
 */

/** Fotos privadas asociadas al identificador del administrador.
 * Se guardan como datos base64 en archivos PHP que bloquean su acceso directo.
 * Solo foto_admin.php puede servir su contenido tras comprobar la sesión.
 */
final class FotoAdministradorService
{
    private const MAX_BYTES = 3145728; // 3 MiB
    private const CABECERA = "<?php http_response_code(404); exit; /*\n";
    private const PIE = "\n*/\n";

    private function directorio(): string
    {
        return dirname(__DIR__) . '/storage/fotos_admin';
    }

    private function ruta(int $id): string
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Cuenta administrativa inválida.');
        }
        return $this->directorio() . '/avatar_' . $id . '.php';
    }

    public function existe(int $id): bool
    {
        return $id > 0 && is_file($this->ruta($id));
    }
    // Valida la imagen antes de conservarla para el perfil.

    public function guardar(int $id, array $archivo): void
    {
        $codigo = (int)($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($codigo !== UPLOAD_ERR_OK) {
            if ($codigo === UPLOAD_ERR_INI_SIZE || $codigo === UPLOAD_ERR_FORM_SIZE) {
                throw new InvalidArgumentException('La foto supera el tamaño permitido por el servidor.');
            }
            throw new InvalidArgumentException('Seleccioná una foto válida antes de guardar.');
        }

        $temporal = $archivo['tmp_name'] ?? null;
        $tamano = (int)($archivo['size'] ?? 0);
        if (!is_string($temporal) || !is_uploaded_file($temporal)) {
            throw new InvalidArgumentException('No se recibió un archivo subido correctamente.');
        }
        if ($tamano < 1 || $tamano > self::MAX_BYTES) {
            throw new InvalidArgumentException('La imagen debe pesar como máximo 3 MB.');
        }
        $contenido = file_get_contents($temporal);
        if ($contenido === false || strlen($contenido) > self::MAX_BYTES) {
            throw new RuntimeException('No se pudo leer la foto.');
        }
        $info = @getimagesizefromstring($contenido);
        $tipos = ['image/jpeg' => true, 'image/png' => true, 'image/webp' => true];
        if (!is_array($info) || !isset($tipos[$info['mime'] ?? '']) ||
            ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1 ||
            ($info[0] ?? 0) > 4096 || ($info[1] ?? 0) > 4096) {
            throw new InvalidArgumentException('Usá una imagen JPG, PNG o WebP de hasta 4096 × 4096 píxeles.');
        }

        $directorio = $this->directorio();
        if (!is_dir($directorio) && !mkdir($directorio, 0700, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo crear el directorio privado de fotos.');
        }
        // Protección adicional para servidores Apache; el .php también bloquea acceso directo.
        $regla = $directorio . '/.htaccess';
        if (!file_exists($regla)) {
            @file_put_contents($regla, "Require all denied\nDeny from all\n");
        }

        $temporalDestino = tempnam($directorio, 'tmp_');
        if ($temporalDestino === false) {
            throw new RuntimeException('No se pudo preparar el almacenamiento de la foto.');
        }
        try {
            $datos = self::CABECERA . base64_encode($contenido) . self::PIE;
            if (file_put_contents($temporalDestino, $datos, LOCK_EX) !== strlen($datos)) {
                throw new RuntimeException('No se pudo guardar la foto.');
            }
            @chmod($temporalDestino, 0600);
            if (!rename($temporalDestino, $this->ruta($id))) {
                throw new RuntimeException('No se pudo actualizar la foto.');
            }
        } finally {
            if (is_file($temporalDestino)) {
                @unlink($temporalDestino);
            }
        }
    }

    public function eliminar(int $id): void
    {
        $ruta = $this->ruta($id);
        if (is_file($ruta) && !unlink($ruta)) {
            throw new RuntimeException('No se pudo quitar la foto de perfil.');
        }
    }

    /** @return array{mime:string, bytes:string}|null */
    public function obtener(int $id): ?array
    {
        $ruta = $this->ruta($id);
        if (!is_file($ruta)) {
            return null;
        }
        $contenido = file_get_contents($ruta);
        if ($contenido === false || !str_starts_with($contenido, self::CABECERA) ||
            !str_ends_with($contenido, self::PIE)) {
            return null;
        }
        $codificado = substr($contenido, strlen(self::CABECERA), -strlen(self::PIE));
        $bytes = base64_decode($codificado, true);
        if ($bytes === false) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (!is_array($info) || !in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }
        return ['mime' => $info['mime'], 'bytes' => $bytes];
    }
}
