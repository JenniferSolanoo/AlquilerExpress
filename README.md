# AlquilerExpress

**Versión:** `1.0.0.0`  
**Proyecto:** Plataforma web de alquiler de vehículos — Proyecto Final de Paradigmas de Programación (UNAH)  
**Ubicación del dominio:** Tegucigalpa y Comayagüela, Honduras (moneda: HNL)

---

## 1. Descripción general

**AlquilerExpress** es una plataforma web multicapa para la gestión de alquiler de vehículos que integra distintos paradigmas de programación (Programación Orientada a Objetos, Programación Funcional y Programación Orientada a Eventos) mediante tecnologías combinadas:

- **Frontend de clientes:** HTML5, CSS3 y JavaScript moderno (ES6+).
- **Portal administrativo:** PHP 8.1+ estructurado por capas (Modelos, Servicios, Controladores y vistas).
- **Backend / API REST:** Python 3.10+ con FastAPI, Pydantic y persistencia local basada en archivos JSON.
- **Integraciones auxiliares:** Asistente virtual **Alky** (puente local de solo lectura en el puerto `8001`) y recuperación de contraseña transaccional mediante **Brevo API v3**.

---

## 2. Arquitectura y puertos del sistema

| Componente | Tecnología | Carpeta raíz | Puerto local |
| --- | --- | --- | --- |
| API REST principal | Python / FastAPI (`uvicorn`) | `AlquilerExpress/Archivos_de_apoyo/backend` | `http://127.0.0.1:8000` |
| Portal de Administradores | PHP 8.1+ (`php -S`) | `AlquilerExpress/Portal_de_administradores` | `http://127.0.0.1:8080` |
| Portal de Clientes | HTML5 / CSS3 / JS (Live Server) | `AlquilerExpress/Portal_de_clientes` | `http://127.0.0.1:5500` |
| Puente público Alky *(opcional)* | Python (`http.server`) | `AlquilerExpress/Archivos_de_apoyo/backend/puente_alky.py` | `http://127.0.0.1:8001` |

---

## 3. Estructura del repositorio

```text
AlquilerExpress-main/
├── README.md                          # Documentación principal del repositorio (v1.0.0.0)
├── .gitignore                         # Reglas de exclusión de archivos locales y secretos
└── AlquilerExpress/                   # Código fuente completo del sistema
    ├── Archivos_de_apoyo/             # Backend FastAPI, CSS, JavaScript e imágenes
    ├── Portal_de_administradores/     # Aplicación administrativa en PHP
    └── Portal_de_clientes/            # Vistas HTML del portal público de clientes
```

Cada carpeta y subcarpeta del repositorio contiene su propio archivo `README.md` (versión `1.0.0.0`) con el detalle técnico de sus archivos, clases, métodos, rutas y flujo de datos.

---

## 4. Puesta en marcha rápida

1. **Encender el Backend (FastAPI — puerto `8000`):**
   ```bash
   cd AlquilerExpress/Archivos_de_apoyo/backend
   python3 -m venv .venv
   source .venv/bin/activate
   pip install fastapi uvicorn "pydantic[email]"
   python -m uvicorn app.main:app --reload --port 8000
   ```
2. **Encender el Portal de Administradores (PHP — puerto `8080`):**
   ```bash
   cd AlquilerExpress/Portal_de_administradores
   php -d upload_max_filesize=8M -d post_max_size=10M -S 127.0.0.1:8080
   ```
3. **Abrir el Portal de Clientes (Live Server — puerto `5500`):**
   Abrir `AlquilerExpress/Portal_de_clientes/inicio.html` con **Live Server** desde Visual Studio Code.
4. *(Opcional)* **Configurar clave especial de Gestión de Usuarios:**
   ```bash
   cd AlquilerExpress/Archivos_de_apoyo/backend
   python configurar_clave_gestion.py
   ```

---

## 5. Control de versiones y seguridad

- Las credenciales sensibles locales (`config_brevo.local.json`, `config_gestion.local.json`) se excluyen mediante `.gitignore` y nunca deben subirse al repositorio.
- Las contraseñas nuevas se almacenan con hash **PBKDF2-HMAC-SHA256** (`310,000` iteraciones y sal aleatoria de 16 bytes).
- El portal administrativo implementa sesiones estrictas, cookies `HttpOnly` / `SameSite=Lax`, expiración por inactividad de 10 minutos y protección **CSRF** en todas las operaciones mutables.
