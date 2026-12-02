# Carpeta `Archivos_de_apoyo/backend/app/database/data/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/database/data/`

---

## 1. Propósito técnico

Actúa como la base de datos documental local del sistema **AlquilerExpress**. Cada entidad del negocio se persiste en su propio archivo `.json` estructurado como un arreglo de objetos, administrado por `app/database/database.py`.

---

## 2. Esquema técnico de archivos JSON

### Archivos incluidos en el repositorio
| Archivo | Entidad | Campos principales del registro |
| --- | --- | --- |
| `vehiculos.json` | Flota vehicular | `id`, `placa`, `marca`, `modelo`, `anio`, `categoria`, `precio_dia`, `estado` (`disponible`, `alquilado`, `fuera_servicio`), `disponible`, `ubicacion`, `imagen`, `capacidad_personas`, `descripcion`. |
| `clientes.json` | Clientes del portal | `id`, `nombre`, `apellido`, `sexo`, `nacionalidad`, `dni`, `pasaporte`, `pais`, `correo`, `telefono`, `licencia`, `password` (hash PBKDF2), `activo`, `foto_cuenta_uid`. |
| `usuarios.json` | Usuarios / Administradores | `id`, `nombre`, `correo`, `password` (hash PBKDF2), `rol` (`admin`), `activo`. |
| `alquileres.json` | Reservas / Alquileres | `id`, `cliente_id`, `vehiculo_id`, `dias`, `fecha_inicio`, `fecha_fin`, `estado` (`activo`, `devuelto`), `total`. |
| `facturas.json` | Facturación generada | `id`, `numero` (`FAC-00001`), `fecha`, `alquiler_id`, `cliente` (`id`, `nombre`, `correo`), `detalle`, `subtotal`, `impuesto`, `total`, `estado_pago` (`pendiente`, `pagada`). |

### Archivos creados automáticamente bajo demanda
| Archivo | Cuándo se crea | Contenido |
| --- | --- | --- |
| `compras.json` | Al registrar la primera adquisición en `POST /compras/`. | Historial de compras de unidades (`id`, `vehiculo_id`, `placa`, `costo_unitario`, `total_compra`, `proveedor`, `fecha`). |
| `pagos.json` | Al registrar el primer pago en `POST /pagos/`. | Pagos simulados asociados a facturas (`id`, `factura_id`, `monto`, `metodo`, `estado`, `fecha`). |
| `recuperaciones.json` | Al solicitar el primer restablecimiento en `POST /recuperacion/solicitar`. | Digests SHA-256 de tokens de un solo uso con marca de creación y vencimiento (20 minutos). |

---

## 3. Consideraciones de integridad y seguridad

- **Nunca guardar contraseñas en texto plano en nuevos registros:** tanto clientes como administradores emplean hashes `pbkdf2_sha256$310000$<sal>$<digest>`.
- **No eliminar manualmente `vehiculos.json`, `clientes.json` ni `usuarios.json`** si se desea conservar la consistencia referencial con `alquileres.json` y `facturas.json`.
- El puente de solo lectura `puente_alky.py` consulta directamente `vehiculos.json` y `alquileres.json` sin exponer IDs internos ni placas.
