<?php
declare(strict_types=1);

/*
 * AlquilerExpress | SesionAdministrador
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Manejo de sesión administrativa y validación CSRF.
 */

class SesionAdministrador
{
    public function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $tiempoLimite = 10 * 60;

        if (
            isset($_SESSION['ultima_actividad']) &&
            time() - $_SESSION['ultima_actividad'] > $tiempoLimite
        ) {
            $_SESSION = [];
            session_regenerate_id(true);
        }

        $_SESSION['ultima_actividad'] = time();

        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
    }
    // Protege los formularios contra envíos externos no autorizados.

    public function tokenCsrf(): string
    {
        return (string)($_SESSION['csrf'] ?? '');
    }

    public function csrfValido(string $token): bool
    {
        return $token !== '' && hash_equals($this->tokenCsrf(), $token);
    }

    public function esAdministrador(): bool
    {
        return is_array($_SESSION['administrador'] ?? null)
            && ($_SESSION['administrador']['rol'] ?? '') === 'admin';
    }

    public function tokenPersonal(): string
    {
        return (string)($_SESSION['administrador']['token'] ?? '');
    }

    public function exigirAdministrador(): void
    {
        $this->iniciar();
        if (!$this->esAdministrador()) {
            header('Location: login.php');
            exit;
        }
    }

    public function guardar(Administrador $administrador): void
    {
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $_SESSION['administrador'] = $administrador->aArray();
    }

    public function datosAdministrador(): array
    {
        return is_array($_SESSION['administrador'] ?? null) ? $_SESSION['administrador'] : [];
    }

    public function cerrar(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parametros = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $parametros['path'], $parametros['domain'],
                $parametros['secure'], $parametros['httponly']);
        }
        session_destroy();
    }
}
