<?php
declare(strict_types=1);

/*
 * AlquilerExpress | comun
 * Versión: 1.0.0.0
 * Autor: Ing. Jennifer Amalia Solano Rodriguez
 * Cuenta: 20241000883
 * Función: Inicialización de dependencias compartidas del portal PHP.
 */

// Cargador simple de clases del portal administrativo.
spl_autoload_register(function (string $clase): void {
    $carpetas = ['Modelos', 'Servicios', 'Controladores'];
    foreach ($carpetas as $carpeta) {
        $archivo = dirname(__DIR__) . '/' . $carpeta . '/' . $clase . '.php';
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

// La API corre en la misma computadora que PHP.
const API_URL = 'http://127.0.0.1:8000';

// Una función de presentación, sin lógica del negocio.
function escapar(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
