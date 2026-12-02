# Carpeta `Portal_de_administradores/storage/fotos_admin/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_administradores/storage/fotos_admin/`

---

## 1. Propósito técnico

Almacena de manera privada las fotografías de perfil de los administradores del sistema, gestionadas exclusivamente por `Servicios/FotoAdministradorService.php` y servidas bajo sesión autenticada a través de `foto_admin.php`.

---

## 2. Mecanismo de protección y archivos

| Archivo | Propósito técnico |
| --- | --- |
| `.htaccess` | Bloquea el acceso HTTP directo en servidores Apache (`Require all denied` / `Deny from all`). |
| `index.php` | Devuelve HTTP `404` inmediato (`http_response_code(404); exit;`) para impedir el listado del directorio incluso en servidores sin `.htaccess` (como `php -S`). |
| `avatar_{id}.php` | Archivo privado asociado al ID de cada administrador (ejemplo: `avatar_1.php`, `avatar_3.php`). Almacena la imagen codificada en Base64 dentro de un bloque de comentario PHP precedido por `<?php http_response_code(404); exit; /*`, bloqueando cualquier acceso directo desde el navegador. |

---

## 3. Permisos y ciclo de vida

- Los archivos se crean de manera atómica con permisos restrictivos (`0600`) al subir una foto en `perfil.php`.
- Al solicitar `foto_admin.php`, PHP valida la sesión administrativa, lee el archivo correspondiente al ID autenticado, decodifica los bytes y envía únicamente la imagen con `Cache-Control: private, no-store`.
