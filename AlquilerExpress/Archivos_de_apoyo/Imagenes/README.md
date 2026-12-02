# Carpeta `Archivos_de_apoyo/Imagenes/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/Imagenes/`

---

## 1. Propósito técnico

Directorio contenedor de los activos gráficos estáticos del proyecto **AlquilerExpress** utilizados por el portal público de clientes. Centralizar las imágenes en esta ruta permite organizar los activos por categoría y evitar rutas duplicadas en las vistas HTML y CSS.

---

## 2. Subcarpetas que contiene

| Subcarpeta | Descripción técnica | Documentación |
| --- | --- | --- |
| `Logos/` | Logotipos oficiales de la plataforma AlquilerExpress en formato PNG. | [Ver README](./Logos/README.md) |

---

## 3. Notas técnicas

- Las fotografías dinámicas de la flota vehicular **no** se almacenan en esta carpeta; se gestionan en `Archivos_de_apoyo/backend/app/media/vehiculos/` y se sirven mediante FastAPI (`/vehiculos/fotos/{nombre}`).
- El logotipo utilizado en el portal administrativo tiene su propia copia aislada en `Portal_de_administradores/assets/AlquilerExpress_Logotipo.png` para funcionar bajo la raíz del servidor PHP (`:8080`).
