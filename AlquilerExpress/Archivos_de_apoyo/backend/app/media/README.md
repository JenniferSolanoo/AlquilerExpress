# Carpeta `Archivos_de_apoyo/backend/app/media/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/media/`

---

## 1. Propósito técnico

Directorio raíz de almacenamiento multimedia gestionado por el backend de **AlquilerExpress**. Aísla los archivos binarios subidos dinámicamente durante la operación del sistema (como fotografías del catálogo vehicular) del código fuente y de los registros JSON.

---

## 2. Subcarpetas que contiene

| Subcarpeta | Descripción técnica | Documentación |
| --- | --- | --- |
| `vehiculos/` | Imágenes rasterizadas (`.jpg`, `.png`, `.webp`) de los vehículos del catálogo, servidas públicamente mediante FastAPI. | [Ver README](./vehiculos/README.md) |

---

## 3. Seguridad del almacenamiento

Los archivos de esta carpeta nunca se ejecutan ni se exponen directamente por ruta de sistema de archivos arbitraria; su lectura HTTP pasa estrictamente por validación de nombre y extensión en el endpoint `GET /vehiculos/fotos/{nombre}`.
