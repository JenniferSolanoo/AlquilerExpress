# Carpeta `Archivos_de_apoyo/Javascript/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/Javascript/`

---

## 1. Propósito técnico

Agrupa toda la lógica de programación del lado del cliente (**JavaScript ES6+**) correspondiente a la capa de interacción en el navegador, estructurada por área funcional.

Esta carpeta implementa tanto **Programación Orientada a Objetos** (clases como `Api`, `Almacenamiento`, `Buscador`, `Vehiculo`, `ListaVehiculos`, `Reserva`, `Portal`, `LoginForm`) como **Programación Orientada a Eventos** (`DOMContentLoaded`, `submit`, `click`, `change` y eventos personalizados como `busqueda` y `reservaConfirmada`).

---

## 2. Subcarpetas que contiene

| Subcarpeta | Descripción técnica | Documentación |
| --- | --- | --- |
| `Clientes/` | Scripts que controlan el consumo de FastAPI, persistencia en `localStorage`, autenticación, registro, recuperación de contraseña, catálogo, buscador, reservas y perfil del cliente. | [Ver README](./Clientes/README.md) |

---

## 3. Nota arquitectónica

Los scripts específicos del panel interno de administración (como `vehiculos.js`, `admin-avatar.js`, `admin-mobile-nav.js` y `admin-password-toggle.js`) residen por separado en `Portal_de_administradores/assets/` para mantenerse autocontenidos dentro del servidor PHP.
