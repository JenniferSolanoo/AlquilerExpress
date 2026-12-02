# Carpeta `Portal_de_administradores/assets/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_administradores/assets/`

---

## 1. Propósito técnico

Contiene todos los recursos estáticos (**CSS, JavaScript e imagen de logotipo**) exclusivos del **Portal de Administradores** (`http://127.0.0.1:8080`). Mantenerlos aquí garantiza que el servidor PHP pueda servirlos directamente por ruta relativa (`assets/...`) de forma independiente al portal de clientes.

---

## 2. Inventario detallado archivo por archivo

### Hojas de estilo (CSS)
| Archivo | Líneas | Vista(s) PHP | Descripción técnica |
| --- | --- | --- | --- |
| `login.css` | 318 | `login.php` | Diseño dividido de la pantalla de acceso administrativo (panel de marca + tarjeta de inicio de sesión, alertas de error y enlace de retorno a clientes). |
| `dashboard.css` | 480 | `dashboard.php`, `perfil.php`, `vehiculos.php`, `gestion_usuarios.php` | Hoja maestra del panel interno: layout con barra lateral fija (`sidebar`), encabezado superior (`topbar`), banner de bienvenida, tarjetas de métricas (`stats-grid`), formularios y pie de página. |
| `admin-mobile.css` | 169 | Todas las vistas del panel interno | Estilos responsivos del encabezado móvil, menú lateral deslizable (drawer) y fondo semitransparente (`backdrop`) para pantallas `<= 800px`. |
| `vehiculos.css` | 156 | `vehiculos.php` | Estilos aislados para la gestión de flota: formularios de creación/edición, zona de previsualización de fotografía, tabla/tarjetas de vehículos y sección opcional de compra. |
| `gestion-usuarios.css` | 48 | `gestion_usuarios.php` | Ajustes específicos de pestañas (Administradores / Clientes), pantalla de desbloqueo por clave especial y tablas CRUD. |
| `perfil.css` | 127 | `perfil.php` | Importa `dashboard.css` y añade los estilos de la tarjeta de perfil, avatar editable, diálogo modal de foto y formularios de datos/contraseña. |
| `crear_admin.css` | 899 | Histórico / estilos extendidos | Estilos detallados originalmente creados para la vista de registro de administradores. |
| `admin.css` | 97 | Base compartida | Reglas base administrativas de soporte. |

### Scripts de interacción (JavaScript)
| Archivo | Líneas | Responsabilidad técnica |
| --- | --- | --- |
| `admin-mobile-nav.js` | 45 | Controla el menú lateral accesible en pantallas `<= 800px` (`window.matchMedia`), gestionando `aria-expanded`, propiedad `inert`, cierre con tecla `Escape`, clic en `backdrop` y restauración de foco. |
| `admin-avatar.js` | 67 | Administra el modal `<dialog id="avatar-dialog">` en `perfil.php`: valida JPG/PNG/WebP de hasta 3 MB en cliente, crea previsualización con `URL.createObjectURL()`, libera memoria al cerrar/salir (`revokeObjectURL`) y evita envíos duplicados. |
| `admin-password-toggle.js` | 14 | Alterna la visibilidad (`password` ↔ `text`) de cualquier campo asociado a botones con `[data-password-toggle]` y `aria-controls`, actualizando `aria-pressed` y `aria-label`. |
| `vehiculos.js` | 113 | Agrupa 3 módulos IIFE independientes para `vehiculos.php`: (1) previsualización local y validación (JPG/PNG/WebP `<= 5 MB`) de fotos de vehículos con opción de quitar foto; (2) selectores dependientes `marca → modelo` leyendo `#flota-modelos-json` sin perder modelos previos; (3) despliegue condicional de campos de compra con `[data-purchase-toggle]`. |

### Activo gráfico
| Archivo | Descripción |
| --- | --- |
| `AlquilerExpress_Logotipo.png` | Logotipo oficial de AlquilerExpress servido en el login, barra lateral y encabezado móvil del panel administrativo. |
