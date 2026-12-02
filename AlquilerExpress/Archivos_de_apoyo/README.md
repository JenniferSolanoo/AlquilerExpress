# Carpeta `Archivos_de_apoyo/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/`

---

## 1. Propósito técnico

Centraliza todos los recursos de soporte técnico que alimentan al sistema **AlquilerExpress**: la API backend en Python/FastAPI, las hojas de estilo CSS del portal de clientes, la lógica de frontend en JavaScript y los archivos gráficos institucionales.

Separar estos recursos de las vistas HTML permite mantener rutas relativas limpias (`../Archivos_de_apoyo/...`) y desacoplar la presentación, el comportamiento del cliente y el servidor de datos.

---

## 2. Subcarpetas que contiene

| Subcarpeta | Rol en el sistema | Documentación |
| --- | --- | --- |
| `backend/` | Servidor API REST en Python (FastAPI), modelos POO, operaciones funcionales, esquemas Pydantic, persistencia JSON, media de vehículos, seguridad de gestión y puente Alky. | [Ver README](./backend/README.md) |
| `Clientes/` | Hojas de estilo CSS exclusivas de todas las vistas del `Portal_de_clientes/`. | [Ver README](./Clientes/README.md) |
| `Javascript/` | Contenedor de scripts frontend organizados por módulo (`Clientes/`). | [Ver README](./Javascript/README.md) |
| `Imagenes/` | Contenedor de recursos gráficos y logotipos de la marca (`Logos/`). | [Ver README](./Imagenes/README.md) |

---

## 3. Dependencias con otros módulos

- **`Portal_de_clientes/`** carga sus estilos desde `../Archivos_de_apoyo/Clientes/*.css`, sus scripts desde `../Archivos_de_apoyo/Javascript/Clientes/*.js` y los logotipos desde `../Archivos_de_apoyo/Imagenes/Logos/`.
- **`Portal_de_administradores/`** consume la API alojada en `backend/` a través de HTTP (`http://127.0.0.1:8000`) y guarda las fotografías subidas de vehículos dentro de `backend/app/media/vehiculos/`.
