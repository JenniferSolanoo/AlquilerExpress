# AlquilerExpress | Recuperar contraseña usando Brevo (GRATIS)

Esta integración envía correos de recuperación desde FastAPI con **la API de Brevo**, no con SMTP.
No requiere instalar paquetes Python nuevos para el envío, porque utiliza la librería estándar.

## Instalación (sirve si ya instalaste la versión SMTP)

1. Haz una copia de tu proyecto, especialmente de `clientes.json`.
2. Abre el ZIP y fusiona su carpeta `AlquilerExpress` con tu proyecto actual. **No reemplaces tus JSON.**
3. Ejecuta desde la carpeta principal `AlquilerExpress`: `python INSTALAR_RECUPERACION.py`.
   - Si ya corriste el instalador anterior, los cambios repetidos se omiten.
   - `app/routers/recuperacion.py` se sustituye por la versión de Brevo.
   - Si has personalizado ese router, conserva una copia antes de reemplazarlo.
4. Dentro de `Archivos_de_apoyo/backend`, duplica `config_brevo.ejemplo.json` y renómbralo `config_brevo.local.json`.
5. Abre **solo el archivo local** y establece:
   - `api_key`: pega **TU** clave API de Brevo (comienza por `xkeysib-`), sin enviarla al chat.
   - `remitente`: el correo de AlquilerExpress que ya verificaste en Brevo.
   - `url_restablecimiento`: la URL exacta del HTML de restablecimiento en tu servidor local.
6. Reinicia FastAPI desde `Archivos_de_apoyo/backend`:

   `python -m uvicorn app.main:app --reload --port 8000`

7. Comprueba `http://127.0.0.1:8000/docs`; deben existir `POST /recuperacion/solicitar` y `POST /recuperacion/restablecer`.
8. Abre `Portal_de_clientes/inicio.html` desde tu servidor local y usa «¿Olvidaste tu contraseña?».

## Dirección para restablecer

- Si inicias Live Server desde **AlquilerExpress**: `http://127.0.0.1:5500/Portal_de_clientes/restablecerContrasena.html`.
- Si inicias Live Server desde **Portal_de_clientes**: `http://127.0.0.1:5500/restablecerContrasena.html`.
- Si tu servidor usa otro puerto (5501, 5502, etc.), actualízalo en la configuración.

**Importante:** el enlace con `127.0.0.1` solo sirve para abrirlo en la **misma computadora** donde corre el sitio. Desde otro dispositivo el enlace no funcionará. Para una demostración universitaria, abre el correo y el enlace en esa computadora.

## Brevo

- Necesitas una **clave API**, no una clave SMTP.
- La clave requiere permiso **Emails transaccionales: Todos**.
- Si activaste la restricción por direcciones IP, autoriza la IP pública desde la que sale FastAPI. No es la `127.0.0.1`.
- El remitente debe coincidir con la dirección verificada en Brevo. Si usas `@gmail.com`, Brevo puede sustituir el remitente y algunos correos podrían ir a spam o ser rechazados.
- Puede ser necesario que Brevo habilite el envío transaccional en tu cuenta. No se garantiza la entrega solo por verificar el remitente.

## Seguridad y pruebas

- Enlace válido por **20 minutos** y de **un solo uso**.
- El servidor solo guarda el hash SHA-256 del token; no devuelve el token al navegador en la solicitud.
- El formulario no revela si el correo corresponde a una cuenta existente.
- Contraseñas nuevas se guardan con PBKDF2-SHA256.
- Cada cliente conserva los datos de su cuenta y sus fotos de perfil.
- El ZIP **NO contiene ninguna clave real**. `config_brevo.local.json` está excluido de Git mediante `.gitignore`.
- Si no llega el correo, revisa la sección de correos transaccionales en Brevo, la carpeta spam, permisos, claves, remitente y autorización de IPs.

Para publicar el proyecto en internet son necesarias medidas adicionales, pero esta integración se pensó para el entorno académico local.
