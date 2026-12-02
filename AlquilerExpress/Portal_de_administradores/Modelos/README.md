# Carpeta `Portal_de_administradores/Modelos/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_administradores/Modelos/`

---

## 1. Propósito técnico

Define las entidades de dominio del portal administrativo en **PHP 8.1+**, aplicando tipado estricto (`declare(strict_types=1)`) e inmutabilidad mediante propiedades `public readonly` para garantizar que los datos de sesión de un administrador sean siempre consistentes y válidos.

---

## 2. Descripción detallada de `Administrador.php`

### `class Administrador`
| Miembro | Firma / Tipo | Descripción técnica |
| --- | --- | --- |
| `__construct` | `(public readonly int $id, public readonly string $nombre, public readonly string $correo, public readonly string $rol = 'admin')` | Valida invariantes obligatorias: `$id > 0`, `$correo !== ''` y `$rol === 'admin'`. Lanza `InvalidArgumentException` si no se cumplen. |
| `desdeRespuesta` | `public static function desdeRespuesta(array $datos): self` | Fábrica estática que construye una instancia segura a partir del diccionario JSON devuelto por FastAPI (`/login/` o `/usuarios/{id}/perfil`). |
| `aArray` | `public function aArray(): array` | Serializa los datos públicos (`id`, `nombre`, `correo`, `rol`) para almacenarlos en `$_SESSION['administrador']`. |

---

## 3. Interacción con el portal

- Instanciado por `AutenticacionService::ingresar()` y `PerfilAdministradorService::guardarDatos()` / `cambiarContrasena()`.
- Consumido por `SesionAdministrador::guardar(Administrador $administrador)`.
