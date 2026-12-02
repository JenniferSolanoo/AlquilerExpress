# Carpeta `Archivos_de_apoyo/backend/app/schemas/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/schemas/`

---

## 1. Propósito técnico

Contiene los contratos de validación de datos (**Data Transfer Objects / DTOs**) construidos con **Pydantic v2**. Garantizan que toda carga útil JSON recibida por los endpoints de FastAPI cumpla tipos de datos, formatos de correo electrónico (`EmailStr`), longitudes mínimas/máximas y rangos numéricos antes de llegar a la lógica de negocio.

---

## 2. Esquemas definidos en `alquilerexpress_schema.py`

| Clase Pydantic | Endpoint(s) asociados | Campos y reglas principales |
| --- | --- | --- |
| `LoginRequest` | `POST /login/` | Acepta `usuario` o `correo`, y `contrasena` o `password`. Expone métodos auxiliares `identificador()` y `clave()`. |
| `SolicitarRestablecimiento` | `POST /recuperacion/solicitar` | `correo: EmailStr`. |
| `ConfirmarRestablecimiento` | `POST /recuperacion/restablecer` | `token` (40–256 chars) y `contrasena_nueva` (8–128 chars). |
| `UsuarioCreate` | `POST /usuarios/`, `POST /gestion-usuarios/administradores` | `nombre`, `correo: EmailStr`, `password`, `rol = "admin"`. |
| `UsuarioUpdate` | `PUT /usuarios/{id}`, `PUT /gestion-usuarios/administradores/{id}` | Campos opcionales: `nombre`, `correo`, `password`, `rol`, `activo`. |
| `UsuarioPerfilUpdate` | `PUT /usuarios/{id}/perfil` | Exige `contrasena_actual`; opcionales `nombre`, `correo`, `contrasena_nueva`. |
| `ClienteCreate` | `POST /clientes/`, `POST /gestion-usuarios/clientes` | `nombre`, `apellido`, `sexo`, `nacionalidad`, `dni`, `pasaporte`, `pais`, `licencia`, `telefono`, `correo: EmailStr`, `contrasena`/`password` (con `@field_validator` de compatibilidad) y `aceptarTerminos`. |
| `ClienteUpdate` | `PUT /clientes/{id}`, base de `ActualizarClienteGestion` | Todos los campos opcionales más `contrasena_actual` para autoedición de perfil. |
| `VehiculoCreate` | `POST /vehiculos/` | `placa` (4–16 chars), `marca`, `modelo`, `anio`, `categoria`, `precio_dia`, `estado`, `disponible`, `ubicacion`, `imagen`, `capacidad_personas` (`ge=2, le=18`) y `descripcion` (`max_length=240`). |
| `VehiculoUpdate` | `PUT /vehiculos/{id}` | Versión parcial con todos los atributos opcionales y las mismas restricciones de capacidad y descripción. |
| `CalculadoraCostoRequest` | `POST /vehiculos/calcular-costo` | `vehiculo_id`, `dias`, `tasa_impuesto = 0.15`. |
| `CompraCreate(VehiculoCreate)` | `POST /compras/` | Hereda todos los campos de `VehiculoCreate` y añade `costo_unitario` (`ge=0`) y `proveedor`. |
| `AlquilerCreate` | `POST /alquileres/` | `cliente_id`, `vehiculo_id`, `dias`, `fecha_inicio`, `fecha_fin`, `ubicacion_recogida`, `edad_conductor`, `tasa_impuesto = 0.15`. |
| `PagoCreate` | `POST /pagos/` | `factura_id`, `monto`, `metodo = "simulado_tarjeta"`. |

---

## 3. Dependencia requerida

Al utilizar `EmailStr`, este módulo requiere instalar Pydantic con soporte de validación de correo:
```bash
pip install "pydantic[email]"
```
