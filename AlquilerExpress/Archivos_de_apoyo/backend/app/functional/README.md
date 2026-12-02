# Carpeta `Archivos_de_apoyo/backend/app/functional/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/functional/`

---

## 1. Propósito técnico

Implementa el **Paradigma de Programación Funcional** dentro del backend de AlquilerExpress. Agrupa **funciones puras** (sin efectos secundarios ni mutación de argumentos de entrada), **funciones de orden superior** y transformaciones declarativas con `filter`, `map`, `reduce` y expresiones `lambda`.

---

## 2. Descripción detallada de `operaciones.py`

| Función | Firma | Técnica funcional aplicada | Descripción técnica |
| --- | --- | --- | --- |
| `aplicar_filtro` | `(predicado: Callable[[dict], bool], elementos: Iterable[dict]) -> list[dict]` | Función de orden superior + `filter` | Recibe un predicado booleano y una colección de diccionarios, devolviendo una nueva lista con los elementos que cumplen la condición. |
| `filtrar_vehiculos` | `(vehiculos, solo_disponibles=False, marca=None, anio=None, categoria=None) -> list[dict]` | Composición de filtros + `lambda` | Encadena filtros puros sobre una copia de la lista de vehículos según disponibilidad, marca (insensible a mayúsculas), año exacto y categoría. |
| `calcular_importe_linea` | `(item: dict) -> float` | Función pura | Calcula `round(cantidad * precio_unitario, 2)` para una línea de detalle de factura. |
| `proyectar_detalles_con_importe` | `(detalles: list[dict]) -> list[dict]` | `map` + `lambda` + inmutabilidad (`{**d}`) | Genera una nueva lista de detalles añadiendo la clave `"importe"` a cada elemento sin mutar los diccionarios originales. |
| `sumar_importes` | `(detalles_con_importe: list[dict]) -> float` | `functools.reduce` + `lambda` | Acumula la suma de todos los importes de las líneas y redondea el subtotal a 2 decimales. |
| `calcular_totales_factura` | `(detalles: list[dict], tasa_impuesto: float = 0.15) -> dict` | Composición funcional pura | Pipeline completo: proyecta líneas, calcula `subtotal`, aplica `tasa_impuesto` (15% ISV por defecto) y devuelve `{"detalles", "subtotal", "impuesto", "total"}`. |

---

## 3. Consumidores dentro del backend

- `app/routers/vehiculos.py` utiliza `filtrar_vehiculos()` en `GET /vehiculos/`.
- `app/routers/alquileres.py` utiliza `calcular_totales_factura()` en `POST /alquileres/` para generar el alquiler y su factura asociada.
