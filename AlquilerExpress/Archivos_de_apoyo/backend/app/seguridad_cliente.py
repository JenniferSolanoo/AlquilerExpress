# AlquilerExpress | seguridad_cliente
# Versión: 1.0.0.0
# Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Creación y validación de sesiones de clientes.

"""Sesiones firmadas y limitadas a clientes, sin dependencias externas."""
from __future__ import annotations

import base64
import hashlib
import hmac
import json
import secrets
import time
from pathlib import Path

from fastapi import Header, HTTPException
from app.database.database import leer_registros

_CONFIG = Path(__file__).resolve().parent.parent / "config_portal_cliente.local.json"


def _clave() -> bytes:
    if not _CONFIG.exists():
        _CONFIG.write_text(json.dumps({"clave": secrets.token_urlsafe(48)}), encoding="utf-8")
        try:
            _CONFIG.chmod(0o600)
        except OSError:
            pass
    clave = json.loads(_CONFIG.read_text(encoding="utf-8")).get("clave", "")
    if len(clave) < 40:
        raise RuntimeError("La clave del portal de clientes debe tener al menos 40 caracteres")
    return clave.encode("utf-8")


def _codificar(datos: bytes) -> str:
    return base64.urlsafe_b64encode(datos).rstrip(b"=").decode("ascii")


def _revision(cliente: dict) -> str:
    return hashlib.sha256(str(cliente.get("password", "")).encode()).hexdigest()[:24]


def emitir_token_cliente(cliente: dict) -> str:
    if not cliente.get("activo", True):
        raise HTTPException(status_code=403, detail="La cuenta está desactivada")
    ahora = int(time.time())
    carga = {"id": int(cliente["id"]), "iat": ahora, "exp": ahora + 12 * 3600,
             "nonce": secrets.token_hex(8), "revision": _revision(cliente), "tipo": "cliente"}
    cuerpo = _codificar(json.dumps(carga, separators=(",", ":"), sort_keys=True).encode())
    firma = _codificar(hmac.new(_clave(), cuerpo.encode("ascii"), hashlib.sha256).digest())
    return cuerpo + "." + firma


# Exige una sesión válida para los datos privados del cliente.
def requerir_cliente(authorization: str | None = Header(None)) -> dict:
    if not authorization or not authorization.startswith("Bearer "):
        raise HTTPException(status_code=401, detail="Iniciá sesión como cliente")
    try:
        cuerpo, firma = authorization[7:].split(".", 1)
        firma_esperada = _codificar(hmac.new(_clave(), cuerpo.encode("ascii"), hashlib.sha256).digest())
        if not hmac.compare_digest(firma, firma_esperada):
            raise ValueError("Firma incorrecta")
        carga = json.loads(base64.urlsafe_b64decode(cuerpo + "=" * (-len(cuerpo) % 4)))
        ahora = int(time.time())
        if (carga.get("tipo") != "cliente" or int(carga["exp"]) <= ahora
                or int(carga["iat"]) > ahora + 30):
            raise ValueError("Sesión caducada")
        cliente = next((c for c in leer_registros("clientes")
                        if int(c.get("id", -1)) == int(carga["id"])), None)
        if (not cliente or not cliente.get("activo", True)
                or _revision(cliente) != carga.get("revision")):
            raise ValueError("Cuenta inactiva o contraseña modificada")
        return cliente
    except (ValueError, KeyError, TypeError, UnicodeError, OverflowError, json.JSONDecodeError):
        raise HTTPException(status_code=401, detail="Sesión vencida o inválida. Iniciá sesión nuevamente")
