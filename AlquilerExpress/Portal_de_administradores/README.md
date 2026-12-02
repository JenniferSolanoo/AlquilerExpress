# Carpeta `Portal_de_administradores/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_administradores/`

---

## 1. Propósito técnico

Aplicación web administrativa interna de **AlquilerExpress**, escrita en **PHP 8.1+ (`declare(strict_types=1)`)** con arquitectura en capas (Modelos, Servicios, Controladores, utilidades comunes y vistas). Opera en el puerto **`8080`** y consume el backend **FastAPI (`http://127.0.0.1:8000`)** únicamente desde el servidor PHP, evitando exponer claves internas o tokens administrativos al navegador.

---

## 2. Subcarpetas que contiene

| Subcarpeta | Capa / Responsabilidad | Documentación |
| --- | --- | --- |
| `Controladores/` | Controladores que procesan formularios POST (login, perfil, registro de admin). | [Ver README](./Controladores/README.md) |
| `Modelos/` | Objetos de dominio inmutables (`Administrador`). | [Ver README](./Modelos/README.md) |
| `Servicios/` | Servicios de negocio, cliente HTTP a FastAPI, sesiones/CSRF, fotos y métricas. | [Ver README](./Servicios/README.md) |
| `includes/` | Autoloader de clases, constante `API_URL` y helper XSS `escapar()`. | [Ver README](./includes/README.md) |
| `assets/` | Hojas CSS, scripts JS y logotipo propios del portal administrativo. | [Ver README](./assets/README.md) |
| `storage/` | Almacenamiento privado en disco para avatares de administradores (`fotos_admin/`). | [Ver README](./storage/README.md) |

---

## 3. Descripción detallada de archivos PHP en este nivel

| Archivo | Protección | Responsabilidad técnica |
| --- | --- | --- |
| `index.php` | Sesión iniciada | Enrutador de entrada: redirige a `dashboard.php` si existe sesión administrativa activa, o a `login.php` en caso contrario. |
| `login.php` | Pública + CSRF | Pantalla de autenticación administrativa. Valida credenciales mediante `LoginController`, recuerda la URL del portal de clientes (`origen_clientes`) o detecta automáticamente Live Server en puertos `5500–5503`, `5173` y `3000` para habilitar el enlace *«Volver al inicio de sesión de clientes»*. |
| `logout.php` | `POST` + CSRF | Cierra de forma segura la sesión (`SesionAdministrador::cerrar()`) y redirige a `login.php`. Rechaza peticiones que no sean `POST` con HTTP `405`. |
| `dashboard.php` | `exigirAdministrador()` | Panel principal de control. Muestra el resumen de operaciones obtenido vía `ResumenService` (clientes, vehículos, alquileres y facturas), menú lateral responsivo y acceso a los módulos administrativos. |
| `vehiculos.php` | `exigirAdministrador()` + CSRF | Módulo completo de gestión de flota y compras. Permite crear, editar, marcar disponibilidad, registrar compras (`POST /compras/`) y eliminar vehículos; gestiona subida/reemplazo seguro de fotografías JPG/PNG/WebP (máx. 5 MB) hacia `Archivos_de_apoyo/backend/app/media/vehiculos/` y catálogos dependientes marca→modelo. |
| `gestion_usuarios.php` | `exigirAdministrador()` + CSRF + Token temporal | CRUD administrativo de administradores y clientes protegido por una segunda barrera (clave especial de gestión). Obtiene un token temporal en `POST /gestion-usuarios/desbloquear` (8 min), lo guarda exclusivamente en `$_SESSION` y lo envía al backend mediante `ClienteApi::gestion()`. |
| `perfil.php` | `exigirAdministrador()` + CSRF | Permite al administrador actualizar su nombre, correo y contraseña (comprobando disponibilidad del endpoint `PUT /usuarios/{id}/perfil` vía `/openapi.json`) y subir o eliminar su fotografía privada mediante `FotoAdministradorService`. |
| `foto_admin.php` | `exigirAdministrador()` | Endpoint autenticado que lee los bytes de la fotografía privada del administrador desde `storage/fotos_admin/` y los sirve con `Content-Type` verificado, `X-Content-Type-Options: nosniff` y `Cache-Control: private, no-store`. |
| `crear_admin.php` | `exigirAdministrador()` | Redirección de compatibilidad hacia `gestion_usuarios.php?tipo=administradores`. |

---

## 4. Ejecución del servidor PHP

Desde esta carpeta (`Portal_de_administradores/`):
```bash
php -d upload_max_filesize=8M -d post_max_size=10M -S 127.0.0.1:8080
```
