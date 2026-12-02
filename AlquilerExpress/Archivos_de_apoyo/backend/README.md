# Carpeta `Archivos_de_apoyo/backend/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/`

---

## 1. Propósito técnico

Es el punto de entrada y raíz operativa del **Backend en Python (FastAPI)** de **AlquilerExpress**. Desde este directorio se ejecuta el servidor API principal (puerto `8000`), se configura la clave independiente de gestión de usuarios y se ejecuta opcionalmente el puente de solo lectura para el asistente virtual **Alky** (puerto `8001`).

---

## 2. Estructura y contenido

### Subcarpetas
| Subcarpeta | Descripción técnica | Documentación |
| --- | --- | --- |
| `app/` | Paquete principal de la aplicación FastAPI (enrutadores, modelos POO, esquemas Pydantic, operaciones funcionales, base de datos JSON, seguridad y media). | [Ver README](./app/README.md) |

### Archivos en este nivel
| Archivo | Descripción técnica |
| --- | --- |
| `configurar_clave_gestion.py` | Utilidad interactiva de línea de comandos (`python configurar_clave_gestion.py`) que solicita una contraseña exclusiva de mínimo 12 caracteres (usando `getpass`), genera su hash PBKDF2 con `Usuario.crear_hash()`, la guarda en `config_gestion.local.json` y garantiza que la regla `**/config_gestion.local.json` esté en `.gitignore`. |
| `puente_alky.py` | Servidor HTTP ligero e independiente (`ThreadingHTTPServer`) que escucha exclusivamente en `127.0.0.1:8001` (configurable con `ALKY_PUERTO`). Expone dos endpoints de **solo lectura**: `GET /alky/info` (devuelve catálogo público sanitizado de vehículos, sin IDs ni placas, moneda HNL y lista de servicios, leyendo en vivo `vehiculos.json` y `alquileres.json`) y `GET /alky/salud`. Rechaza `POST/PUT/PATCH/DELETE` con HTTP `405`. |

### Archivos de configuración local *(generados por el usuario, excluidos de Git)*
| Archivo local | Función |
| --- | --- |
| `config_gestion.local.json` | Almacena el hash `clave_hash` para autorizar el desbloqueo de `/gestion-usuarios/`. |
| `config_brevo.local.json` | Almacena `api_key` (`xkeysib-...`), `remitente` y `url_restablecimiento` para el envío de correos de recuperación mediante Brevo API v3. |

---

## 3. Dependencias de Python y ejecución

**Requisitos:** Python `3.10+` y paquetes:
```bash
pip install fastapi uvicorn "pydantic[email]"
```

**Comandos de ejecución (desde esta carpeta):**
- **Servidor API principal:**
  ```bash
  python -m uvicorn app.main:app --reload --port 8000
  ```
  Documentación interactiva Swagger disponible en `http://127.0.0.1:8000/docs`.
- **Configurar clave de gestión (una sola vez):**
  ```bash
  python configurar_clave_gestion.py
  ```
- **Puente del asistente Alky *(opcional)*:**
  ```bash
  python puente_alky.py
  ```
