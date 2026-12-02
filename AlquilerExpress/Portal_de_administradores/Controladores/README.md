# Carpeta `Portal_de_administradores/Controladores/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_administradores/Controladores/`

---

## 1. Propósito técnico

Contiene la capa de **Controladores** del portal administrativo en PHP. Cada controlador actúa como intermediario entre las vistas (`login.php`, `perfil.php`, etc.) y la capa de `Servicios/`, encargándose de validar el token **CSRF**, extraer y normalizar los campos de `$_POST`, delegar las reglas de negocio al servicio correspondiente y traducir excepciones en mensajes seguros para el usuario.

---

## 2. Descripción detallada archivo por archivo

### `LoginController.php` — `class LoginController`
- **Dependencias inyectadas:** `AutenticacionService $autenticacion`, `SesionAdministrador $sesion` (propiedades `private readonly`).
- **Método `procesar(array $formulario): string`:**
  1. Verifica `csrfValido()` en el formulario.
  2. Invoca `$this->autenticacion->ingresar($correo, $contrasena)`.
  3. Persiste el objeto `Administrador` en la sesión con `$this->sesion->guardar($administrador)`.
  4. Devuelve cadena vacía (`''`) en caso de éxito o un mensaje legible ante `InvalidArgumentException`, `RuntimeException` o `Throwable`.

### `PerfilAdministradorController.php` — `class PerfilAdministradorController`
- **Dependencias inyectadas:** `PerfilAdministradorService $servicio`, `SesionAdministrador $sesion`.
- **Método `procesar(array $datos): array`:** devuelve `['mensaje' => ..., 'error' => ...]`.
  - Valida el token CSRF y la existencia de la sesión activa (`id > 0`).
  - Soporta dos acciones explícitas vía `$_POST['accion']`:
    - `'datos'`: llama a `guardarDatos($id, $nombre, $correo, $contrasena_actual)`.
    - `'contrasena'`: verifica coincidencia entre `contrasena_nueva` y `confirmar_contrasena`, y llama a `cambiarContrasena($id, $contrasena_actual, $nueva)`.
  - Refresca los datos del administrador en sesión (`$this->sesion->guardar($administrador)`) para actualizar inmediatamente la barra lateral y el dashboard.

### `RegistroAdministradorController.php` — `class RegistroAdministradorController`
- **Dependencias inyectadas:** `RegistroAdministradorService $servicio`, `SesionAdministrador $sesion`.
- **Método `procesar(array $formulario): string`:**
  - Valida CSRF y confirma que `contrasena === confirmacion`.
  - Delega la creación a `$this->servicio->registrar($nombre, $correo, $contrasena, $clave_exclusiva)`.
  - Retorna `''` al completarse o el mensaje de error correspondiente.

---

## 3. Carga automática

Todas las clases de esta carpeta se cargan bajo demanda mediante `spl_autoload_register` definido en `Portal_de_administradores/includes/comun.php`.
