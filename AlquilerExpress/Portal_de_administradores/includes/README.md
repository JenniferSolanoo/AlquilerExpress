# Carpeta `Portal_de_administradores/includes/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_administradores/includes/`

---

## 1. Propósito técnico

Contiene el archivo de arranque común (**bootstrap**) que todas las páginas del portal administrativo incluyen al inicio (`require_once __DIR__ . '/includes/comun.php';`). Evita `require` repetitivos, centraliza la URL del backend y provee sanitización HTML contra ataques XSS.

---

## 2. Descripción detallada de `comun.php`

| Elemento | Descripción técnica |
| --- | --- |
| `declare(strict_types=1);` | Activa verificación estricta de tipos en PHP 8.1+. |
| `spl_autoload_register(...)` | Cargador automático que busca cualquier clase solicitada por orden dentro de las carpetas `Modelos/`, `Servicios/` y `Controladores/` (`{carpeta}/{Clase}.php`). |
| `const API_URL = 'http://127.0.0.1:8000';` | Constante global con la dirección base del servidor FastAPI consumida por defecto por `ClienteApi` y `vehiculos.php`. |
| `function escapar(?string $valor): string` | Función auxiliar de presentación que aplica `htmlspecialchars($valor ?? '', ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')` para imprimir datos de forma segura en plantillas HTML sin riesgo de XSS. |
