# Carpeta `Portal_de_administradores/Servicios/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_administradores/Servicios/`

---

## 1. Propósito técnico

Contiene la capa de **Servicios** del portal administrativo en PHP. Encapsula toda la comunicación HTTP hacia FastAPI, la gestión segura de sesiones y tokens CSRF, la autenticación administrativa, el cálculo de métricas del panel y el almacenamiento privado de fotografías de perfil.

---

## 2. Descripción detallada archivo por archivo

### `ClienteApi.php` — `class ClienteApi`
Cliente HTTP nativo de PHP (usando `stream_context_create` y `file_get_contents`, timeout de 6 s) hacia `API_URL` (`http://127.0.0.1:8000`):
- **Métodos públicos:** `obtener($ruta)`, `publicar($ruta, $datos)`, `actualizar($ruta, $datos)`, `eliminar($ruta)`.
- **`publicarConClave($ruta, $datos, $clave)`:** envía cabecera `X-Admin-Creation-Key` desde el servidor PHP (bloqueando inyección CRLF `\r\n`).
- **`gestion($ruta, $metodo, $token, $datos = null)`:** envía el token temporal `X-Admin-Gestion-Token` solo de servidor a servidor.
- **Manejo de errores:** detecta caída del puerto `8000`, decodifica JSON y traduce respuestas HTTP `>= 400` extrayendo `detail` en `RuntimeException`.

### `SesionAdministrador.php` — `class SesionAdministrador`
Administra el ciclo de vida seguro de la sesión PHP:
- **`iniciar()`:** activa `session.use_strict_mode = 1`, configura cookies `httponly = true`, `samesite = 'Lax'` y `secure` en HTTPS; aplica expiración automática por inactividad de **10 minutos** (`600 s`) regenerando el ID de sesión, y genera token CSRF de 64 caracteres hexadecimales (`bin2hex(random_bytes(32))`).
- **`tokenCsrf()` / `csrfValido(string $token)`:** validación en tiempo constante mediante `hash_equals()`.
- **`esAdministrador()` / `exigirAdministrador()`:** verifica rol `'admin'` y redirige a `login.php` si no hay sesión válida.
- **`guardar(Administrador $administrador)` / `datosAdministrador()` / `cerrar()`:** guarda, lee y destruye completamente la sesión (incluyendo eliminación de cookie).

### `AutenticacionService.php` — `class AutenticacionService`
- **`ingresar(string $correo, string $contrasena): Administrador`:** valida correo con `FILTER_VALIDATE_EMAIL`, envía credenciales a `POST /login/`, exige `autenticado === true`, `tipo === 'usuario'`, `rol === 'admin'` y `activo === true`, y devuelve `Administrador::desdeRespuesta($datos)`.

### `PerfilAdministradorService.php` — `class PerfilAdministradorService`
- **`guardarDatos($id, $nombre, $correo, $contrasenaActual)`:** valida longitud UTF-8 del nombre (`2–80`), formato de correo (`<= 120`) y contraseña actual; ejecuta `PUT /usuarios/{id}/perfil`.
- **`cambiarContrasena($id, $actual, $nueva)`:** exige entre `12` y `128` caracteres, valida diferencia con `hash_equals()` y ejecuta `PUT /usuarios/{id}/perfil`.

### `RegistroAdministradorService.php` — `class RegistroAdministradorService`
- **`registrar($nombre, $correo, $contrasena, $claveExclusiva)`:** valida nombre, correo, contraseña (`>= 12` caracteres) y clave exclusiva, y envía la creación de administrador mediante `ClienteApi::publicarConClave()`.

### `ResumenService.php` — `class ResumenService`
- **`obtenerResumen(): array`:** define los 4 módulos del dashboard (`/clientes/conteo`, `/vehiculos/`, `/alquileres/`, `/facturas/`) y aplica **programación funcional en PHP (`array_map`)** para consultar cada endpoint y transformar cada definición en una tarjeta con su conteo real o estado de aviso si FastAPI no responde.

### `FotoAdministradorService.php` — `final class FotoAdministradorService`
Almacena de forma privada los avatares de los administradores dentro de `storage/fotos_admin/avatar_{id}.php`:
- **Validaciones en `guardar($id, $archivo)`:** máximo **3 MiB**, solo `image/jpeg`, `image/png` o `image/webp` verificados con `getimagesizefromstring()`, resolución máxima `4096 × 4096 px`.
- **Protección de archivo:** codifica la imagen en Base64 envuelta dentro de un comentario PHP precedido por `<?php http_response_code(404); exit; /*`, impidiendo ejecución o lectura directa vía HTTP incluso si se accede a la ruta física. Escritura atómica con `tempnam()` + `chmod 0600` + `rename()`.
- **Métodos adicionales:** `existe($id)`, `obtener($id)` (decodifica y revalida MIME) y `eliminar($id)`.
