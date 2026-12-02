# Carpeta `Archivos_de_apoyo/backend/app/routers/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/routers/`

---

## 1. Propósito técnico

Define toda la superficie de **endpoints HTTP REST** de la API FastAPI. Cada archivo encapsula un `APIRouter` independiente por dominio de negocio, aplicando validación automática con Pydantic (`app/schemas/`), reglas POO (`app/models/`), transformaciones funcionales (`app/functional/`), controles de autorización (`app/seguridad_gestion.py`) y persistencia en JSON (`app/database/`).

---

## 2. Catálogo completo de routers y endpoints

### `auth.py` — Prefijo `/login`
| Método | Ruta | Descripción técnica |
| --- | --- | --- |
| `POST` | `/login/` | Autentica tanto administradores (`usuarios.json` por correo) como clientes (`clientes.json` por correo o DNI). Verifica que la cuenta esté activa y valida la contraseña con `verificar_password()`. Devuelve `{"autenticado": true, "tipo": "usuario"\|"cliente", "datos": {...}}` sin contraseña, o HTTP `401`. |

### `clientes.py` — Prefijo `/clientes`
| Método | Ruta | Protección | Descripción técnica |
| --- | --- | --- | --- |
| `GET` | `/clientes/conteo` | Pública | Devuelve `{"total": N}` para el resumen del dashboard administrativo. |
| `GET` | `/clientes/` | `exigir_gestion` | Lista todos los clientes omitiendo `password`. |
| `GET` | `/clientes/{cliente_id}` | `exigir_gestion` | Obtiene un cliente por ID sin `password`. |
| `POST` | `/clientes/` | Pública | Registra un nuevo cliente (`201`). Exige términos aceptados, valida DNI de 13 dígitos (hondureños) o pasaporte+país (extranjeros), impide duplicados de correo/DNI/licencia/pasaporte+país y guarda contraseña con hash PBKDF2. |
| `PUT` | `/clientes/{cliente_id}` | Contraseña actual | Actualiza el perfil del cliente comprobando `contrasena_actual` (`401`), bloquea cambios de `activo` (`403`) y revalida duplicados. |
| `DELETE` | `/clientes/{cliente_id}` | `exigir_gestion` | Elimina un cliente (si corresponde a las reglas del router). |

### `vehiculos.py` — Prefijo `/vehiculos`
| Método | Ruta | Descripción técnica |
| --- | --- | --- |
| `GET` | `/vehiculos/` | Lista la flota sincronizando estado `"alquilado"` contra alquileres activos y aplica `filtrar_vehiculos()` (`disponibles`, `marca`, `anio`, `categoria`). |
| `POST` | `/vehiculos/calcular-costo` | Calcula `subtotal`, `impuesto` (15% por defecto) y `total` usando `Vehiculo.calcular_costo_alquiler(dias)`. |
| `POST` | `/vehiculos/` | Registra un automóvil físico nuevo (`201`) validando unicidad de placa (ignorando guiones y espacios) y prohibiendo creación inicial como `"alquilado"`. |
| `PUT` | `/vehiculos/{vehiculo_id}` | Actualiza datos del vehículo protegiendo unicidad de placa y transiciones de estado cuando existe un alquiler activo (`409`). |
| `GET` | `/vehiculos/fotos/{nombre}` | Sirve fotografías públicas desde `app/media/vehiculos/` validando regex estricta `[a-f0-9]{32}.(jpg\|png\|webp)`. |
| `DELETE` | `/vehiculos/{vehiculo_id}` | Elimina una unidad solo si no tiene historial en `alquileres.json` ni `compras.json` (en caso contrario responde `409`). |

### `alquileres.py` — Prefijo `/alquileres`
| Método | Ruta | Descripción técnica |
| --- | --- | --- |
| `GET` | `/alquileres/` | Devuelve todos los registros de alquileres. |
| `POST` | `/alquileres/` | Crea un alquiler (`201`): verifica cliente y vehículo disponible, marca la unidad como `"alquilado"`, calcula totales con `calcular_totales_factura()`, persiste el alquiler y genera automáticamente su factura `FAC-XXXXX` en estado `"pendiente"`. |
| `PUT` | `/alquileres/{alquiler_id}/devolver` | Marca el alquiler como `"devuelto"` y restaura el vehículo a `"disponible"`. |

### `compras.py` — Prefijo `/compras`
| Método | Ruta | Descripción técnica |
| --- | --- | --- |
| `GET` | `/compras/` | Lista el historial de adquisiciones de flota. |
| `POST` | `/compras/` | Registra una compra (`201`): crea primero el vehículo físico mediante `crear_vehiculo()` (con placa propia) y guarda la operación con `costo_unitario`, `proveedor` y marca temporal ISO. |

### `facturas.py` — Prefijo `/facturas`
| Método | Ruta | Descripción técnica |
| --- | --- | --- |
| `GET` | `/facturas/` | Lista todas las facturas generadas. |
| `GET` | `/facturas/{factura_id}` | Consulta una factura por ID (`404` si no existe). |
| `DELETE` | `/facturas/{factura_id}` | Elimina una factura por ID. |

### `pagos.py` — Prefijo `/pagos`
| Método | Ruta | Descripción técnica |
| --- | --- | --- |
| `GET` | `/pagos/` | Lista todos los pagos registrados. |
| `POST` | `/pagos/` | Registra un pago simulado (`201`), valida existencia de factura y `monto > 0`, guarda el pago con estado `"pagado_simulado"` y actualiza `estado_pago` de la factura a `"pagada"`. |

### `usuarios.py` — Prefijo `/usuarios`
| Método | Ruta | Protección | Descripción técnica |
| --- | --- | --- | --- |
| `GET` | `/usuarios/` | `exigir_gestion` | Lista usuarios sin contraseñas. |
| `GET` | `/usuarios/{usuario_id}` | `exigir_gestion` | Obtiene un usuario por ID. |
| `POST` | `/usuarios/` | `exigir_gestion` | Crea un usuario con correo único y contraseña hasheada PBKDF2. |
| `PUT` | `/usuarios/{usuario_id}/perfil` | Contraseña actual | Permite al administrador editar su propio nombre, correo o contraseña (mín. 12 caracteres, diferente a la actual) sin alterar `rol` ni `activo`. |
| `PUT` | `/usuarios/{usuario_id}` | `exigir_gestion` | Actualiza atributos generales de usuario. |
| `DELETE` | `/usuarios/{usuario_id}` | `exigir_gestion` | Elimina un usuario por ID. |

### `gestion_usuarios.py` — Prefijo `/gestion-usuarios`
| Método | Ruta | Protección | Descripción técnica |
| --- | --- | --- | --- |
| `POST` | `/gestion-usuarios/desbloquear` | Clave especial local | Verifica la clave configurada y emite el token temporal (`X-Admin-Gestion-Token`, 8 min). |
| `GET/POST/PUT/DELETE` | `/gestion-usuarios/administradores[/{id}]` | `exigir_gestion` | CRUD completo de administradores. Exige contraseñas >= 12 caracteres, correos únicos e impide desactivar o eliminar al último administrador activo (`409`). |
| `GET/POST/PUT/DELETE` | `/gestion-usuarios/clientes[/{id}]` | `exigir_gestion` | CRUD completo de clientes desde administración. Reutiliza validación de duplicados, valida DNI/pasaporte, preserva `foto_cuenta_uid` e impide eliminar clientes con alquileres registrados (`409`). |

### `recuperacion.py` — Prefijo `/recuperacion`
| Método | Ruta | Descripción técnica |
| --- | --- | --- |
| `POST` | `/recuperacion/solicitar` | Lee `config_brevo.local.json`, aplica límite por IP (5 solicitudes / 15 min) y espera entre envíos (90 s), genera un token aleatorio de 32 bytes (almacenando únicamente su digest SHA-256 con 20 min de vigencia en `recuperaciones.json`) y envía el enlace por correo vía Brevo REST API v3 sin revelar si el correo existe. |
| `POST` | `/recuperacion/restablecer` | Valida el token de un solo uso y vigencia, actualiza la contraseña del cliente con hash PBKDF2 y consume/elimina el token utilizado. |
