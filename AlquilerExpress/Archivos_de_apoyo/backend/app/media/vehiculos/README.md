# Carpeta `Archivos_de_apoyo/backend/app/media/vehiculos/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/media/vehiculos/`

---

## 1. Propósito técnico

Almacena las fotografías reales de los automóviles registrados en el catálogo de **AlquilerExpress**. Permite que el Portal de Administradores (PHP) guarde nuevas imágenes al crear o editar unidades y que tanto el portal admin como el portal de clientes las visualicen a través de la API FastAPI.

---

## 2. Ciclo de vida y formato de archivos

- **Escritura:** `Portal_de_administradores/vehiculos.php` (`guardarFotografia()`) valida que el archivo:
  - Pese como máximo **5 MB**.
  - Tenga tipo MIME real verificado por `finfo` y `getimagesize()`: solo **`image/jpeg` (`.jpg`)**, **`image/png` (`.png`)** o **`image/webp` (`.webp`)** *(rechaza SVG y scripts)*.
  - Tenga resolución máxima de **6500 × 6500 px**.
  - Se renombre con un identificador aleatorio hexadecimal de 32 caracteres (`bin2hex(random_bytes(16))`), evitando colisiones y ataques de traversal.
- **Lectura pública:** `app/routers/vehiculos.py` expone `GET /vehiculos/fotos/{nombre}`:
  - Valida estrictamente el patrón regex `^[a-f0-9]{32}\.(?:jpg|png|webp)$`.
  - Responde con `FileResponse`, `Content-Type` correspondiente, `X-Content-Type-Options: nosniff` y caché `public, max-age=86400`.
- **Eliminación:** `eliminarFotografiaPropia()` borra del disco únicamente las imágenes gestionadas por el prefijo de la API al reemplazar o quitar una fotografía.

---

## 3. Permisos requeridos

El usuario del sistema operativo que ejecuta el servidor PHP (`php -S`) debe contar con permisos de escritura sobre esta carpeta (modo `0775`) para subir y reemplazar imágenes sin errores.
