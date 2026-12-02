# Carpeta `Archivos_de_apoyo/backend/app/models/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/backend/app/models/`

---

## 1. Propósito técnico

Implementa el **Paradigma de Programación Orientada a Objetos (POO)** del backend de AlquilerExpress. Define las entidades del dominio con **encapsulamiento** (atributos privados/protegidos y `@property`), **herencia** (`Usuario` y `Cliente` heredan de `Persona`), **validaciones de negocio** y **serialización** a diccionarios (`to_dict()`).

---

## 2. Jerarquía de clases

```text
Persona (persona.py)
 ├── Usuario (usuario.py)   [Hash PBKDF2-HMAC-SHA256 + roles administrativos]
 └── Cliente (cliente.py)   [Datos de identificación, licencia y contacto]

Vehiculo (vehiculo.py)      [Unidad física identificada por placa única]
```

---

## 3. Descripción detallada archivo por archivo

### `persona.py` — `class Persona`
- **Atributos encapsulados:** `_id`, `_nombre`, `__correo`, `__activo`.
- **Propiedades y validaciones:**
  - `id` (solo lectura).
  - `nombre` (getter/setter; rechaza cadenas vacías con `ValueError`).
  - `correo` (getter/setter; exige `@` con `ValueError`).
  - `activo` (solo lectura), controlado por los métodos `activar()` y `desactivar()`.

### `usuario.py` — `class Usuario(Persona)`
- Extiende `Persona` agregando `__password` y `rol` (por defecto `"admin"`).
- **Métodos estáticos criptográficos (biblioteca estándar, sin dependencias externas):**
  - `crear_hash(password)`: genera un hash `pbkdf2_sha256$310000$<sal_hex_32>$<digest_hex>` usando `hashlib.pbkdf2_hmac` y `secrets.token_hex(16)`.
  - `comprobar_clave(password_ingresada, valor_guardado)`: valida hashes PBKDF2 (verificando rango de rondas `100,000`–`1,000,000`) mediante `hmac.compare_digest()` para prevenir ataques de tiempo, manteniendo compatibilidad con contraseñas legadas.
- **Métodos de instancia:** `verificar_password(password_ingresada)` y `to_dict(incluir_password=False)` (por seguridad omite la contraseña por defecto).

### `cliente.py` — `class Cliente(Persona)`
- Extiende `Persona` incorporando `telefono`, `licencia`, `apellido`, `sexo`, `nacionalidad`, `dni`, `pasaporte`, `pais` y `__password`.
- **`verificar_password(password_ingresada)`**: delega la comprobación segura en `Usuario.comprobar_clave()`.
- **`to_dict(incluir_password=False)`**: serializa todos los atributos del cliente ocultando el campo `password` salvo indicación explícita al persistir.

### `vehiculo.py` — `class Vehiculo`
- Representa un automóvil físico individual identificado por `placa` única (sin manejo de stock por modelo).
- **Validaciones en `__init__`:**
  - `marca`, `modelo` y `categoria` obligatorios.
  - `anio` entre `1950` y `2100`.
  - `precio_dia > 0` (encapsulado en `__precio_dia`, redondeado a 2 decimales).
  - `capacidad_personas` entre `2` y `18`.
  - `imagen` vacía o URL válida `http://` / `https://`.
  - `placa` normalizada a mayúsculas sin espacios (`[A-Z0-9][A-Z0-9-]{2,15}`).
  - `estado` restringido a `{"disponible", "alquilado", "fuera_servicio"}`.
  - `descripcion` máximo `240` caracteres.
- **Propiedades y métodos:** `precio_dia` (getter/setter), `disponible` (propiedad derivada `estado == "disponible"`), `marcar_no_disponible()`, `marcar_disponible()`, `calcular_costo_alquiler(dias)` y `to_dict()`.
