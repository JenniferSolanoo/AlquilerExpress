# Carpeta `Archivos_de_apoyo/backend/app/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/`

---

## 1. Propósito técnico

Constituye el paquete principal de la aplicación **FastAPI**. Ensambla la instancia ASGI, configura el middleware CORS, registra los 10 enrutadores REST del sistema, centraliza la seguridad temporal de gestión administrativa y organiza las capas internas (modelos, esquemas, lógica funcional, persistencia y archivos multimedia).

---

## 2. Subcarpetas que contiene

| Subcarpeta | Capa / Responsabilidad | Documentación |
| --- | --- | --- |
| `routers/` | Endpoints HTTP REST de todos los recursos del sistema. | [Ver README](./routers/README.md) |
| `models/` | Entidades de dominio en Programación Orientada a Objetos (`Persona`, `Usuario`, `Cliente`, `Vehiculo`). | [Ver README](./models/README.md) |
| `schemas/` | Modelos de validación de entrada/salida con Pydantic v2. | [Ver README](./schemas/README.md) |
| `functional/` | Módulo de Programación Funcional con funciones puras, orden superior, `filter`, `map` y `reduce`. | [Ver README](./functional/README.md) |
| `database/` | Capa de acceso y persistencia en archivos JSON locales. | [Ver README](./database/README.md) |
| `media/` | Almacenamiento de archivos multimedia servidos por la API (`vehiculos/`). | [Ver README](./media/README.md) |

---

## 3. Descripción detallada de archivos en este nivel

### `main.py`
- Instancia `FastAPI(title="API Rent a Car - Paradigmas de Programación", version="1.0.0")`.
- Registra `CORSMiddleware` con orígenes, métodos y encabezados habilitados (`allow_origins=["*"]`, `allow_credentials=True`, `allow_methods=["*"]`, `allow_headers=["*"]`) para permitir peticiones desde el Portal de Clientes en Live Server.
- Incluye los 10 routers de `app.routers`: `auth`, `recuperacion`, `usuarios`, `gestion_usuarios`, `clientes`, `vehiculos`, `compras`, `alquileres`, `pagos` y `facturas`.
- Expone el endpoint de verificación raíz:
  - `GET /` → `{"mensaje": "Backend FastAPI Rent a Car activo"}`.

### `seguridad_gestion.py`
Implementa una capa de autorización temporal independiente para proteger las operaciones administrativas sensibles (`/gestion-usuarios/*`, `/usuarios/*`, listado de `/clientes/`):
- **Archivo de configuración:** lee `../config_gestion.local.json` (`clave_hash`). Si no existe, responde HTTP `503`.
- **Esquema `SolicitudClave`:** valida el campo `clave` (1 a 256 caracteres).
- **`desbloquear(clave, request)`:**
  - Aplica limitación de intentos por IP: máximo **5 intentos fallidos por minuto** (HTTP `429` al exceder).
  - Verifica la clave mediante `Usuario.comprobar_clave()` (comparación en tiempo constante).
  - Emite un token opaco `secrets.token_urlsafe(32)` válido por **`PERIODO = 480` segundos (8 minutos)** y purga tokens vencidos.
- **`exigir_gestion(x_admin_gestion_token)`:** dependencia FastAPI (`Depends(exigir_gestion)`) que valida el encabezado `X-Admin-Gestion-Token`; si falta o venció, responde HTTP `401`.
