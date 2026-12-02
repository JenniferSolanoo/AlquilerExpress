# AlquilerExpress | seguridad_roles
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Emisión y verificación de tokens para roles internos.

"""Tokens HMAC de acceso interno para PHP (demo local). Sin dependencias nuevas.

El fichero secreto se crea en backend/config_roles.local.json y NO debe subirse a git.
"""
from __future__ import annotations
import base64
import hashlib
import hmac
import json
import secrets
import time
from pathlib import Path
from fastapi import Depends, Header, HTTPException
from app.database.database import leer_registros

CONFIG = Path(__file__).resolve().parent.parent / 'config_roles.local.json'


def _clave() -> bytes:
    if not CONFIG.exists():
        CONFIG.write_text(json.dumps({'clave': secrets.token_urlsafe(48)}), encoding='utf-8')
        try:
            CONFIG.chmod(0o600)
        except OSError:
            pass
    clave = json.loads(CONFIG.read_text(encoding='utf-8')).get('clave', '')
    if len(clave) < 40:
        raise RuntimeError('config_roles.local.json requiere una clave aleatoria segura')
    return clave.encode('utf-8')


def _b64(data: bytes) -> str:
    return base64.urlsafe_b64encode(data).rstrip(b'=').decode('ascii')


def emitir_token(usuario: dict) -> str:
    if usuario.get('rol') not in ('admin', 'empleado') or not usuario.get('activo', True):
        raise ValueError('Rol no autorizado')
    ahora = int(time.time())
    carga = {'id': int(usuario['id']), 'rol': usuario['rol'], 'iat': ahora,
             'exp': ahora + 8 * 3600, 'nonce': secrets.token_hex(8),
             'revision': hashlib.sha256(str(usuario.get('password', '')).encode('utf-8')).hexdigest()[:24]}
    texto = _b64(json.dumps(carga, separators=(',', ':'), sort_keys=True).encode('utf-8'))
    firma = _b64(hmac.new(_clave(), texto.encode('ascii'), hashlib.sha256).digest())
    return texto + '.' + firma


def personal_actual(authorization: str | None = Header(None)) -> dict:
    if not authorization or not authorization.startswith('Bearer '):
        raise HTTPException(401, 'Se requiere iniciar sesión como personal autorizado')
    try:
        token = authorization[7:]
        carga, firma = token.split('.', 1)
        esperada = _b64(hmac.new(_clave(), carga.encode('ascii'), hashlib.sha256).digest())
        if not hmac.compare_digest(firma, esperada):
            raise ValueError('Firma inválida')
        payload = json.loads(base64.urlsafe_b64decode(carga + '=' * (-len(carga) % 4)))
        ahora = int(time.time())
        if int(payload['exp']) < ahora or int(payload['iat']) > ahora + 30:
            raise ValueError('Token vencido')
        persona = next((u for u in leer_registros('usuarios') if int(u.get('id', -1)) == int(payload['id'])), None)
        if (not persona or not persona.get('activo', True)
            or persona.get('rol') not in ('admin', 'empleado')
            or persona['rol'] != payload['rol']
            or hashlib.sha256(str(persona.get('password', '')).encode('utf-8')).hexdigest()[:24] != payload.get('revision')):
            raise ValueError('Usuario sin acceso')
        return {'id': int(persona['id']), 'nombre': persona['nombre'], 'rol': persona['rol']}
    except (ValueError, KeyError, TypeError, UnicodeError, json.JSONDecodeError):
        raise HTTPException(401, 'Sesión inválida o vencida')


def solamente_admin(personal: dict = Depends(personal_actual)) -> dict:
    if personal['rol'] != 'admin':
        raise HTTPException(403, 'Acceso exclusivo de administradores')
    return personal
