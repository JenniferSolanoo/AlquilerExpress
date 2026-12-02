# Carpeta `Archivos_de_apoyo/backend/app/database/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/database/`

---

## 1. Propósito técnico

Implementa la capa de **persistencia local** del backend de AlquilerExpress sin requerir un motor SQL externo. Proporciona funciones utilitarias reutilizables para leer, serializar, guardar y generar identificadores autoincrementales sobre archivos JSON ubicados en la subcarpeta `data/`.

---

## 2. Subcarpetas y archivos

### Subcarpetas
| Subcarpeta | Descripción técnica | Documentación |
| --- | --- | --- |
| `data/` | Repositorio de archivos `.json` que almacenan los registros de vehículos, clientes, usuarios, alquileres, facturas, compras, pagos y tokens de recuperación. | [Ver README](./data/README.md) |

### Archivo `database.py`
| Elemento | Firma | Descripción técnica |
| --- | --- | --- |
| `BASE_DATA_DIR` | `Path` | Constante que apunta a `app/database/data/`. |
| `_ruta_archivo` | `(nombre_entidad: str) -> Path` | Garantiza la existencia de `BASE_DATA_DIR` (`mkdir(parents=True, exist_ok=True)`) y retorna `data/{nombre_entidad}.json`. |
| `leer_registros` | `(nombre_entidad: str) -> list[dict]` | Si el archivo JSON no existe, lo inicializa con `[]`. Si está vacío devuelve `[]`; en caso contrario deserializa y devuelve la lista de diccionarios con codificación UTF-8. |
| `guardar_registros` | `(nombre_entidad: str, registros: list[dict]) -> None` | Sobrescribe el archivo JSON correspondiente con formato legible (`indent=2`, `ensure_ascii=False`, codificación UTF-8). |
| `siguiente_id` | `(registros: list[dict]) -> int` | Calcula el próximo identificador entero positivo (`max(id) + 1`, o `1` si la lista está vacía). |

---

## 3. Interacción con el sistema

Todos los módulos en `app/routers/` importan directamente `leer_registros`, `guardar_registros` y `siguiente_id` desde `app.database.database`, manteniendo el desacoplamiento entre las rutas HTTP y el almacenamiento físico en disco.
