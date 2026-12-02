# Carpeta `AlquilerExpress/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/`

---

## 1. Propósito técnico

Contiene el núcleo completo de la aplicación **AlquilerExpress**, dividiendo el sistema en tres grandes módulos desacoplados que se comunican por HTTP/JSON:

1. **`Archivos_de_apoyo/`**: aloja el servidor backend en FastAPI, los recursos estáticos (CSS, JavaScript e imágenes) compartidos por el portal de clientes y las utilidades de soporte.
2. **`Portal_de_clientes/`**: contiene las vistas HTML orientadas al usuario final (inicio de sesión, registro, catálogo de vehículos, reservas, perfil, recuperación de contraseña, ayuda y términos).
3. **`Portal_de_administradores/`**: contiene la aplicación administrativa escrita en PHP 8.1+ que consume la API REST de FastAPI para gestionar el panel de control, la flota vehicular, compras, perfiles administrativos y el CRUD de usuarios.

---

## 2. Contenido de la carpeta

### Subcarpetas
| Subcarpeta | Descripción técnica | Documentación |
| --- | --- | --- |
| `Archivos_de_apoyo/` | Backend FastAPI, hojas de estilo CSS, scripts JS de clientes y logotipos. | [Ver README](./Archivos_de_apoyo/README.md) |
| `Portal_de_clientes/` | Páginas HTML del portal público para clientes. | [Ver README](./Portal_de_clientes/README.md) |
| `Portal_de_administradores/` | Portal web interno en PHP (Controladores, Modelos, Servicios, vistas y assets). | [Ver README](./Portal_de_administradores/README.md) |

### Archivos en este nivel
| Archivo | Descripción técnica |
| --- | --- |
| `.gitignore` | Reglas de Git locales del proyecto (excluye `__pycache__/`, `.venv/`, `config_brevo.local.json`, `config_gestion.local.json`, entre otros). |
| `INSTALAR_RECUPERACION.py` | Script instalador histórico utilizado para integrar el módulo de recuperación de contraseñas con Brevo. **Ya aplicado**; no requiere volver a ejecutarse. |
| `INSTRUCCIONES_RECUPERACION_BREVO.md` | Guía original paso a paso para configurar la cuenta, remitente verificado y clave API de Brevo. |
| `LEEME_RECUPERACION_BREVO_INTEGRADA.md` | Notas técnicas de la integración ya aplicada de recuperación de contraseñas (endpoints, validez de tokens de 20 minutos y configuración de `config_brevo.local.json`). |

---

## 3. Flujo de comunicación entre módulos

```text
[Portal_de_clientes (HTML + CSS + JS :5500)]
        │  fetch() JSON (CORS habilitado)
        ▼
[Archivos_de_apoyo/backend (FastAPI :8000)] ◄── HTTP JSON (ClienteApi.php) ── [Portal_de_administradores (PHP :8080)]
        │
        ▼
[Archivos_de_apoyo/backend/app/database/data/*.json]
```

- Tanto el portal de clientes como el portal de administradores apuntan por defecto a `http://127.0.0.1:8000`.
- Desde `Portal_de_clientes/inicio.html` existe un enlace directo al portal administrativo en `http://127.0.0.1:8080/login.php`, pasando dinámicamente la URL de origen (`origen_clientes`) para el enlace de retorno.
