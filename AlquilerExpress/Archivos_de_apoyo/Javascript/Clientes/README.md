# Carpeta `Archivos_de_apoyo/Javascript/Clientes/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/Javascript/Clientes/`

---

## 1. Propósito técnico

Contiene todos los módulos JavaScript del **Portal de Clientes**. Gestiona la comunicación asíncrona (`fetch`) con el backend FastAPI (`http://127.0.0.1:8000`), el almacenamiento local de sesión y preferencias en el navegador (`localStorage`), la validación de formularios en cliente y la renderización dinámica del catálogo y modal de reservas.

---

## 2. Descripción detallada archivo por archivo

| Archivo | Clases / Funciones principales | Responsabilidad técnica |
| --- | --- | --- |
| `api.js` | `class Api`, instancia global `window.api` | Cliente HTTP centralizado hacia FastAPI (`window.ALQUILEREXPRESS_API_URL \|\| "http://127.0.0.1:8000"`). Expone `pedir()`, `login()`, `solicitarRecuperacion()`, `restablecerContrasena()`, `registrarCliente()`, `obtenerCliente()`, `actualizarCliente()`, `vehiculosDisponibles()`, `calcularCosto()` (ISV `0.15`) y `reservar()`. Maneja errores de red y respuestas `detail` de FastAPI. |
| `almacenamiento.js` | `class Almacenamiento`, instancia global `window.datos` | Encapsula el acceso seguro a `localStorage` bajo las claves `alquilerexpress_sesion`, `alquilerexpress_favoritos`, `alquilerexpress_reservas` y `alquilerExpressPerfilDemo`. Permite guardar/leer/actualizar sesión, obtener `clienteId()`, cerrar sesión y administrar favoritos y reservas locales. |
| `inicio.js` | `class LoginForm` | Controla el formulario de inicio de sesión (`inicio.html`). Valida el formulario HTML5, invoca `window.api.login()`, guarda la sesión mediante `window.datos.iniciarSesion()`, muestra estados de carga/error y redirige a `portalClientes.html`. |
| `contrasena_inicio_logo.js` | Listener `DOMContentLoaded` | Alterna el tipo de campo (`password` ↔ `text`) en `#contrasena` al pulsar `.ver-contrasena`, actualizando accesibilidad (`aria-label`, `aria-pressed`) y clase `.activa`. |
| `crearCuenta.js` | Listener `DOMContentLoaded` | Controla `formRegistro` en `crearCuenta.html`. Alterna dinámicamente campos obligatorios según nacionalidad (`hondurena` → DNI de 13 dígitos; `extranjera` → pasaporte y país), valida licencia, contraseñas y términos, y registra la cuenta vía `window.api.registrarCliente()`. |
| `recuperacion.js` | Función `mostrar()`, listeners para `formRecuperar` y `formRestablecer` | Gestiona las dos fases de recuperación de contraseña: envío de correo a `POST /recuperacion/solicitar` y lectura del parámetro `?token=` de la URL para confirmar nueva contraseña en `POST /recuperacion/restablecer`. |
| `buscador.js` | `class Buscador` | Administra el formulario `.formulario-busqueda` en `portalClientes.html`. Inicializa fechas mínimas (hoy), sugiere fechas por defecto (+1 a +3 días), sincroniza la fecha de devolución con la de recogida, valida rangos, persiste criterios en `alquilerexpress_busqueda` y dispara el evento personalizado `busqueda`. |
| `vehiculo.js` | `escapar()`, `class Vehiculo` | Representa cada vehículo del catálogo. Formatea nombre y precio (`L XX.XX`), sanitiza texto contra XSS mediante `escapar()`, valida URLs de imagen (`http/https` o `data:image/`) con fallback SVG inline (`imagenPorDefecto()`) y genera el HTML de la tarjeta `.tarjeta-vehiculo`. |
| `lista.js` | `class ListaVehiculos` | Consulta `window.api.vehiculosDisponibles()`, instancia objetos `Vehiculo`, filtra y dibuja las tarjetas dentro de `#listaVehiculos`, maneja favoritos, estado vacío (`#mensajeSinVehiculos`) y abre el modal de detalle/reserva al seleccionar un vehículo. |
| `reserva.js` | `class Reserva` | Crea y administra el elemento `<dialog id="modalReserva">`. Muestra características del vehículo, consulta el desglose de costos (`subtotal`, `impuesto` 15% y `total`) vía `window.api.calcularCosto()`, envía la reserva a `POST /alquileres/` (`window.api.reservar()`) y emite el evento global `reservaConfirmada` para refrescar el catálogo. |
| `portal.js` | `class Portal` | Orquestador principal de `portalClientes.html`. Instancia y coordina `Buscador`, `Reserva` y `ListaVehiculos`, conecta los eventos `busqueda` y `reservaConfirmada`, gestiona el cierre de sesión al volver a `inicio.html` y controla el menú lateral responsivo (`configurarMenu()`). |
| `miPerfil.js` | Listeners de `formularioPerfil` | Controla la visualización y edición de los datos del cliente autenticado (`nombre`, `apellido`, `correo`, `telefono`, `pais`) en `miPerfil.html`. Lee la sesión en `localStorage`, alterna modo edición/cancelación, exige contraseña actual al actualizar en FastAPI (`PUT /clientes/{id}`) y muestra notificaciones temporales. |
| `fotoPerfil.js` | `mostrarFoto()`, listeners de `#fotoPerfil` | Gestiona la selección, validación y previsualización de la foto de perfil del cliente en el navegador, almacenándola en `localStorage` (`alquilerexpress_foto_perfil`) y aplicándola sobre `#avatarIniciales`. |

---

## 3. Flujo de carga recomendado

En las vistas del portal (`portalClientes.html`), los scripts siguen un orden de dependencias:
1. `api.js` y `almacenamiento.js` (capa de servicios globales `window.api` y `window.datos`).
2. `vehiculo.js`, `buscador.js`, `reserva.js`, `lista.js` (componentes del dominio).
3. `portal.js` (inicializador que conecta todos los componentes).
