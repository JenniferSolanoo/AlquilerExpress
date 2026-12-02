# Carpeta `Portal_de_clientes/`

**Versión:** `1.0.0.0`  
**Ruta:** `AlquilerExpress/Portal_de_clientes/`

---

## 1. Propósito técnico

Contiene todas las **vistas HTML5** del portal público orientado a clientes de **AlquilerExpress**. Se sirve de forma estática (por ejemplo, mediante **Live Server** en el puerto `5500`) y se comunica de forma asíncrona con el backend FastAPI (`http://127.0.0.1:8000`) utilizando los módulos JavaScript de `../Archivos_de_apoyo/Javascript/Clientes/` y las hojas CSS de `../Archivos_de_apoyo/Clientes/`.

---

## 2. Descripción detallada archivo por archivo

| Archivo | Título de página | Formulario / Integraciones | Responsabilidad técnica |
| --- | --- | --- | --- |
| `inicio.html` | `AlquilerExpress \| Inicio de sesión` | `#formLogin`, Botpress (Alky), enlace dinámico a `http://127.0.0.1:8080/login.php` | **Página de entrada principal del portal de clientes.** Permite iniciar sesión con correo o identidad (DNI), alternar visibilidad de contraseña, acceder a recuperación de contraseña, ir al registro de nueva cuenta o cambiar al portal administrativo pasando el parámetro `origen_clientes`. |
| `crearCuenta.html` | `AlquilerExpress \| Crear cuenta` | `#formRegistro` | Registro de nuevos clientes con campos dinámicos por nacionalidad (DNI hondureño de 13 dígitos o pasaporte + país de emisión), licencia de conducir, teléfono, correo, contraseña y aceptación obligatoria de términos. |
| `portalClientes.html` | `AlquilerExpress \| Portal del cliente` | `.formulario-busqueda`, `#listaVehiculos`, modal `<dialog>`, Botpress (Alky) | Panel principal del cliente autenticado. Integra buscador por fechas/horas/ubicación/edad, renderización dinámica de vehículos disponibles, sistema de favoritos, cálculo de costo estimado con ISV (15%) y confirmación de alquileres. |
| `miPerfil.html` | `Mi perfil \| AlquilerExpress` | `#formularioPerfil`, `#fotoPerfil` | Visualización y edición de los datos personales del cliente (`nombre`, `apellido`, `correo`, `telefono`, `pais`), cambio de fotografía de perfil (`fotoPerfil.js`) y enlaces rápidos de navegación. |
| `recuperarContrasena.html` | `AlquilerExpress \| Recuperar contraseña` | `#formRecuperar` | Solicita el envío de un correo transaccional de recuperación (Brevo) mediante `POST /recuperacion/solicitar`. |
| `restablecerContrasena.html` | `AlquilerExpress \| Nueva contraseña` | `#formRestablecer` | Lee el parámetro `?token=` de la URL y permite definir una nueva contraseña de al menos 8 caracteres mediante `POST /recuperacion/restablecer`. |
| `ayuda.html` | `Centro de ayuda \| AlquilerExpress` | Botpress (Alky) | Centro de soporte con preguntas frecuentes (FAQ), canales de contacto, ruta de navegación y acceso al asistente virtual Alky. |
| `terminosPrivacidad.html` | `AlquilerExpress \| Términos y Privacidad` | Documento informativo estático | Presenta los Términos de Servicio y la Política de Privacidad de AlquilerExpress con retorno directo al registro. |
| `index.html` | `RentaExpress Tegucigalpa` | Plantilla inicial vacía | Archivo base histórico de la primera versión (contiene `<body>` vacío). **No debe usarse como punto de entrada**; iniciar siempre por `inicio.html`. |

---

## 3. Requisitos de ejecución

- Ejecutar **Live Server** desde la carpeta padre `AlquilerExpress/` (o `AlquilerExpress-main/`) para que las rutas relativas `../Archivos_de_apoyo/...` resuelvan correctamente.
- Tener encendido el backend FastAPI en `http://127.0.0.1:8000` (y el portal PHP en `http://127.0.0.1:8080` para el botón **Administrador**).
