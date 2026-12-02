# Recuperación con Brevo integrada en AlquilerExpress

La integración **YA ESTÁ APLICADA**. No hay que ejecutar `INSTALAR_RECUPERACION.py` otra vez.
Se mantuvieron los archivos `clientes.json`, `usuarios.json`, las reglas de duplicados y los demás módulos del ZIP entregado.

## Configurar Brevo para enviar correos

1. En `Archivos_de_apoyo/backend/`, copia `config_brevo.ejemplo.json` y ponle `config_brevo.local.json`.
2. Reemplaza `api_key` por tu clave API de Brevo, **solo en tu computadora**. No la publiques ni la incluyas en entregas.
3. Reemplaza `remitente` por el correo verificado en Brevo.
4. En `url_restablecimiento` usa la dirección EXACTA de tu servidor de clientes, normalmente:
   - Con Live Server iniciado desde la carpeta del proyecto: `http://127.0.0.1:5500/Portal_de_clientes/restablecerContrasena.html`
   - Con Live Server iniciado desde `Portal_de_clientes`: `http://127.0.0.1:5500/restablecerContrasena.html`
   - Ajusta el puerto si es otro.
5. Reinicia FastAPI en `Archivos_de_apoyo/backend`: `python -m uvicorn app.main:app --reload --port 8000`.
6. Prueba desde `Portal_de_clientes/inicio.html` el enlace **¿Olvidaste tu contraseña?**.

## Qué se añadió
- `Portal_de_clientes/recuperarContrasena.html` y `restablecerContrasena.html`.
- CSS y JS de recuperación en `Archivos_de_apoyo`.
- Endpoints `POST /recuperacion/solicitar` y `POST /recuperacion/restablecer`.
- Token de uso único con 20 minutos de validez y contraseña nueva con hash PBKDF2.
- Enlace de recuperación en el login, sin cambiar el registro de clientes.

## Advertencias
- **Tu clave API no está dentro del ZIP**. Se mostró en un chat anteriormente: revocarla y reemplazarla sigue siendo lo seguro.
- El correo llega realmente solo cuando Brevo está bien configurado y el envío transaccional autorizado.
- Las URL `127.0.0.1` solo funcionan al abrir el correo en el mismo equipo que sirve el proyecto.
- El registro JSON de tokens `app/database/data/recuperaciones.json` se crea automáticamente al solicitar la primera recuperación.
- No borres `clientes.json` ni las fotos para activar esta función.
- Si Brevo tiene filtrado por IP, podría rechazar el backend hasta autorizar la IP pública.
