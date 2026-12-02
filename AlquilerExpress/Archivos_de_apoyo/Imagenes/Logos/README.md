# Carpeta `Archivos_de_apoyo/Imagenes/Logos/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Archivos_de_apoyo/Imagenes/Logos/`

---

## 1. Propósito técnico

Almacena los archivos gráficos de identidad de marca (logotipos oficiales de **AlquilerExpress**) consumidos directamente por las páginas HTML del `Portal_de_clientes/`.

---

## 2. Inventario de archivos

| Archivo | Formato | Uso técnico en el proyecto |
| --- | --- | --- |
| `AlquilerExpress_Logotipo.png` | PNG (con transparencia) | Logotipo principal utilizado en las vistas de clientes (`inicio.html`, `crearCuenta.html`, `portalClientes.html`, `miPerfil.html`, `ayuda.html`, `recuperarContrasena.html`, `restablecerContrasena.html` y `terminosPrivacidad.html`). |
| `AlquilerExspress_logo.png` | PNG | Variante gráfica del logotipo conservada como activo de marca de respaldo en el repositorio. |

---

## 3. Referencia desde el frontend

Las vistas en `Portal_de_clientes/` referencian el logotipo mediante ruta relativa:

```html
<img src="../Archivos_de_apoyo/Imagenes/Logos/AlquilerExpress_Logotipo.png" alt="Logo AlquilerExpress" class="logo">
```

Por esta razón, **Live Server** debe ejecutarse teniendo acceso a la carpeta padre `AlquilerExpress/` para que la ruta `../Archivos_de_apoyo/` resuelva correctamente.
