# AlquilerExpress | recuperacion
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Solicitud y confirmación de recuperación de contraseñas.

"""Recuperación de contraseñas de clientes por Brevo, con enlaces de un solo uso.

La clave API se mantiene en config_brevo.local.json, fuera del repositorio.
Nunca se devuelve el token en la respuesta HTTP.
"""
import hashlib
import hmac
import json
import secrets
import threading
import time
from collections import defaultdict
from pathlib import Path
from urllib.parse import urlsplit, urlunsplit, urlencode
from urllib.request import Request as HttpRequest, urlopen
from urllib.error import HTTPError, URLError

from fastapi import APIRouter, HTTPException, Request
from app.database import database as db
from app.models.usuario import Usuario
from app.schemas.alquilerexpress_schema import (
    SolicitarRestablecimiento, ConfirmarRestablecimiento,
)

router = APIRouter(prefix="/recuperacion", tags=["Recuperar contraseña (clientes)"])

DURACION_SEGUNDOS = 20 * 60
ESPERA_ENTRE_ENVIOS = 90
MAX_SOLICITUDES_IP = 5
VENTANA_IP = 15 * 60
_LOCK = threading.RLock()
_PETICIONES_IP: dict[str, list[int]] = defaultdict(list)
_MENSAJE_SOLICITUD = (
    "Si el correo pertenece a una cuenta activa, recibirás un enlace "
    "para cambiar la contraseña. Revisa también el correo no deseado."
)


def _archivo_configuracion() -> Path:
    return Path(__file__).resolve().parents[2] / "config_brevo.local.json"


def _configuracion() -> dict:
    archivo = _archivo_configuracion()
    if not archivo.is_file():
        raise HTTPException(status_code=503, detail="Brevo todavía no está configurado en el backend.")
    try:
        config = json.loads(archivo.read_text(encoding="utf-8"))
        if not isinstance(config, dict):
            raise ValueError("Configuración inválida")
        for campo in ("api_key", "remitente", "url_restablecimiento"):
            if not isinstance(config.get(campo), str) or not config[campo].strip():
                raise ValueError("Falta un campo")
        config["api_key"] = config["api_key"].strip()
        config["remitente"] = config["remitente"].strip()
        if not config["api_key"].startswith("xkeysib-"):
            raise ValueError("La clave API no tiene el formato esperado")
        if "@" not in config["remitente"]:
            raise ValueError("El remitente debe ser un email")
        partes = urlsplit(config["url_restablecimiento"])
        if (partes.scheme not in ("http", "https") or not partes.netloc
                or partes.username or partes.password or partes.query or partes.fragment):
            raise ValueError("URL de recuperación inválida")
        if partes.scheme == "http" and partes.hostname not in ("127.0.0.1", "localhost"):
            raise ValueError("Fuera del entorno local se exige HTTPS")
        return config
    except (ValueError, TypeError, json.JSONDecodeError, UnicodeDecodeError):
        raise HTTPException(status_code=503, detail="La configuración privada de Brevo no es válida.") from None


def _crear_enlace(config: dict, token: str) -> str:
    partes = urlsplit(config["url_restablecimiento"])
    return urlunsplit((partes.scheme, partes.netloc, partes.path,
                       urlencode([("token", token)]), ""))


# Envía el enlace de recuperación al correo indicado.
def _enviar_email(config: dict, destinatario: str, enlace: str) -> None:
    """Envía un correo transaccional mediante la API REST v3 de Brevo.

    No imprime ni guarda en logs la clave API ni el enlace con token.
    """
    contenido = (
        "Hola,\n\n"
        "Recibimos una solicitud para recuperar la contraseña de tu cuenta de AlquilerExpress.\n\n"
        "Abre este enlace para establecer una nueva contraseña:\n"
        f"{enlace}\n\n"
        "El enlace caduca en 20 minutos y solo puede utilizarse una vez.\n"
        "Si no solicitaste este cambio, puedes ignorar este correo.\n\n"
        "AlquilerExpress\n"
    )
    mensaje = {
        "sender": {"name": "AlquilerExpress", "email": config["remitente"]},
        "to": [{"email": destinatario}],
        "subject": "AlquilerExpress | Restablecer contraseña",
        "textContent": contenido,
    }
    peticion = HttpRequest(
        "https://api.brevo.com/v3/smtp/email",
        data=json.dumps(mensaje, ensure_ascii=False).encode("utf-8"),
        headers={
            "api-key": config["api_key"],
            "accept": "application/json",
            "content-type": "application/json",
        },
        method="POST",
    )
    with urlopen(peticion, timeout=15) as respuesta:
        if not 200 <= respuesta.status < 300:
            raise OSError(f"Brevo respondió HTTP {respuesta.status}")


def _limpiar_registros(registros: list[dict], ahora: int) -> list[dict]:
    return [r for r in registros if int(r.get("vence", 0)) > ahora]


def _limite_ip(request: Request, ahora: int) -> None:
    # Limitación básica por IP para un proyecto con un proceso FastAPI.
    ip = request.client.host if request.client else "desconocida"
    recientes = [t for t in _PETICIONES_IP[ip] if t > ahora - VENTANA_IP]
    if len(recientes) >= MAX_SOLICITUDES_IP:
        raise HTTPException(status_code=429, detail="Demasiadas solicitudes. Intenta más tarde.")
    recientes.append(ahora)
    _PETICIONES_IP[ip] = recientes
    for clave in list(_PETICIONES_IP):
        if not _PETICIONES_IP[clave] or _PETICIONES_IP[clave][-1] <= ahora - VENTANA_IP:
            del _PETICIONES_IP[clave]


@router.post("/solicitar")
def solicitar(data: SolicitarRestablecimiento, request: Request):
    config = _configuracion()  # Se requiere configurar Brevo antes de permitir solicitudes.
    correo = str(data.correo).strip().casefold()
    ahora = int(time.time())
    with _LOCK:
        _limite_ip(request, ahora)
        clientes = db.leer_registros("clientes")
        cliente = next((c for c in clientes
                        if str(c.get("correo", "")).strip().casefold() == correo
                        and c.get("activo", True)), None)
        if cliente is None:
            return {"mensaje": _MENSAJE_SOLICITUD}

        registros = _limpiar_registros(db.leer_registros("recuperaciones"), ahora)
        uid = cliente.get("foto_cuenta_uid")
        # Clientes antiguos pueden no tener el UID de cuenta hasta su primer login.
        if not uid:
            uid = secrets.token_hex(16)
            cliente["foto_cuenta_uid"] = uid
            db.guardar_registros("clientes", clientes)
        if any(r.get("uid") == uid and r.get("creado", 0) > ahora - ESPERA_ENTRE_ENVIOS
               for r in registros):
            return {"mensaje": _MENSAJE_SOLICITUD}

        token = secrets.token_urlsafe(32)
        digest = hashlib.sha256(token.encode("ascii")).hexdigest()
        registros = [r for r in registros if r.get("uid") != uid]
        registros.append({"uid": uid, "cliente_id": cliente["id"],
                          "correo": correo, "digest": digest,
                          "creado": ahora, "vence": ahora + DURACION_SEGUNDOS})
        db.guardar_registros("recuperaciones", registros)

    try:
        _enviar_email(config, cliente["correo"], _crear_enlace(config, token))
    except (HTTPError, URLError, OSError, TimeoutError) as error:
        with _LOCK:
            registros = db.leer_registros("recuperaciones")
            db.guardar_registros("recuperaciones", [r for r in registros if r.get("digest") != digest])
        # No devolver detalles de la petición ni credenciales al navegador.
        # El código HTTP es seguro de registrar; no imprimir el cuerpo de Brevo.
        if isinstance(error, HTTPError):
            print(f"Brevo: no se pudo enviar el correo (HTTP {error.code}).")
        else:
            print("Brevo: no se pudo conectar con el servicio de correo.")
        raise HTTPException(status_code=503, detail="Brevo no pudo enviar el correo. Revisá la clave, los permisos, las IP autorizadas y el remitente.") from None

    return {"mensaje": _MENSAJE_SOLICITUD}


@router.post("/restablecer")
# Valida el enlace de recuperación antes de actualizar la clave.
def restablecer(data: ConfirmarRestablecimiento):
    if not data.contrasena_nueva.strip():
        raise HTTPException(status_code=400, detail="La contraseña no puede estar vacía")
    ahora = int(time.time())
    digest = hashlib.sha256(data.token.encode("utf-8")).hexdigest()
    with _LOCK:
        registros = _limpiar_registros(db.leer_registros("recuperaciones"), ahora)
        registro = next((r for r in registros
                         if hmac.compare_digest(str(r.get("digest", "")), digest)), None)
        if not registro:
            raise HTTPException(status_code=400, detail="El enlace no es válido o ya venció.")

        clientes = db.leer_registros("clientes")
        cliente = next((c for c in clientes if c.get("id") == registro.get("cliente_id")
                        and c.get("foto_cuenta_uid") == registro.get("uid")
                        and str(c.get("correo", "")).strip().casefold() == registro.get("correo")
                        and c.get("activo", True)), None)
        if not cliente:
            raise HTTPException(status_code=400, detail="El enlace no es válido o ya venció.")

        cliente["password"] = Usuario.crear_hash(data.contrasena_nueva)
        # Invalidar los tokens de fotografía ya emitidos antes del cambio de contraseña.
        cliente["foto_cuenta_uid"] = secrets.token_hex(16)
        db.guardar_registros("clientes", clientes)
        db.guardar_registros("recuperaciones", [r for r in registros if r.get("uid") != registro["uid"]])
        return {"mensaje": "Contraseña actualizada. Inicia sesión con tu nueva contraseña."}
