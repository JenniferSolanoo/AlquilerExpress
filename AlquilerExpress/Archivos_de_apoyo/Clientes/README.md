# Carpeta `Archivos_de_apoyo/Clientes/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/Clientes/`

---

## 1. Propósito técnico

Aloja todas las hojas de estilo **CSS3** encargadas de la identidad visual, maquetación responsiva, tipografía, estados de formularios y componentes interactivos del **Portal de Clientes** (`Portal_de_clientes/`).

El sistema visual utiliza una paleta institucional coherente en tonos borgoña/vino (`#945A73`, `#493B43`), fondos suaves rosados/blancos (`#FAEFF4`) y tipografías web (`Montserrat`, `Roboto Slab`, `BBH Bogle`).

---

## 2. Descripción detallada archivo por archivo

| Archivo | Líneas | Vista(s) HTML que lo consumen | Descripción técnica |
| --- | --- | --- | --- |
| `inicio.css` | 1,236 | `inicio.html`, `crearCuenta.html`, `recuperarContrasena.html`, `restablecerContrasena.html` | Hoja base de las pantallas de autenticación. Define el diseño dividido en dos paneles (panel de marca con logotipo/frases y panel de formulario), controles de entrada, botón de visibilidad de contraseña, mensajes de estado y adaptación responsiva. |
| `crearCuenta.css` | 885 | `crearCuenta.html` | Extiende `inicio.css` para el formulario de registro de clientes: rejilla de campos personales, bloques condicionales de nacionalidad (DNI hondureño vs. pasaporte/país extranjero), validación visual, aceptación de términos y diseño adaptable. |
| `recuperacion.css` | 22 | `recuperarContrasena.html`, `restablecerContrasena.html` | Complemento ligero sobre `inicio.css` para ajustar el espaciado, mensajes informativos y enlaces de retorno en el flujo de recuperación y restablecimiento de contraseña. |
| `portalClientes.css` | 1,803 | `portalClientes.html`, `miPerfil.html`, `ayuda.html` | Hoja de estilo principal del portal autenticado. Define variables de color globales, barra superior, menú lateral plegable, portada principal (hero), formulario de búsqueda de vehículos, tarjetas del catálogo, badges de disponibilidad, botones de favoritos, modal `<dialog>` de reserva y media queries para tablet y móvil. |
| `miPerfil.css` | 779 | `miPerfil.html` | Extiende `portalClientes.css` con la cubierta del perfil del cliente, disposición en columnas y tarjetas de datos personales, estados de solo lectura vs. edición, notificaciones tipo toast, enlaces rápidos y estilos responsivos. |
| `fotoPerfil.css` | 68 | `miPerfil.html` | Estilos específicos del componente circular del avatar de cliente (`#avatarIniciales`), superposición de imagen de fondo (`.con-foto`) y botón de cambio de fotografía. |
| `ayuda.css` | 347 | `ayuda.html` | Extiende `portalClientes.css` para el Centro de Ayuda: íconos propios sin dependencia de librerías externas, ruta de navegación (breadcrumb), encabezado hero, tarjetas de contacto, acordeón de preguntas frecuentes (FAQ) y nota inferior. |
| `terminosPrivacidad.css` | 508 | `terminosPrivacidad.html` | Estilos exclusivos del documento legal de Términos de Servicio y Política de Privacidad: encabezado institucional con logotipo y botón de retorno al registro, contenedor de lectura, bloques destacados y jerarquía tipográfica. |

---

## 3. Convenciones técnicas

- **Carga en cascada:** varias vistas cargan primero una hoja base (`inicio.css` o `portalClientes.css`) y después una hoja específica (`crearCuenta.css`, `recuperacion.css`, `miPerfil.css`, `ayuda.css`) para sobrescribir o ampliar reglas sin duplicar el diseño general.
- **Responsividad:** las hojas incluyen breakpoints para pantallas medianas/móviles (por ejemplo `<= 900px`) coordinados con los cambios de clases manejados por JavaScript (`portal.js`).
