# AlquilerExpress | seguridad_operaciones
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Validación de acceso a operaciones administrativas.

"""Autenticación de operaciones administrativas para Alquileres y Facturas."""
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

CONFIG = Path(__file__).resolve().parent.parent / 'config_operaciones.local.json'


def _clave() -> bytes:
    if not CONFIG.exists():
        CONFIG.write_text(json.dumps({'clave': secrets.token_urlsafe(48)}), encoding='utf-8')
        try:
            CONFIG.chmod(0o600)
        except OSError:
            pass
    clave = json.loads(CONFIG.read_text(encoding='utf-8')).get('clave', '')
    if len(clave) < 40:
        raise RuntimeError('La configuración administrativa requiere una clave segura')
    return clave.encode('utf-8')


def _b64(datos: bytes) -> str:
    return base64.urlsafe_b64encode(datos).rstrip(b'=').decode('ascii')


def emitir_token(usuario: dict) -> str:
    if usuario.get('rol') != 'admin' or not usuario.get('activo', True):
        raise ValueError('Solo administradores activos pueden acceder')
    ahora = int(time.time())
    datos = {
        'id': int(usuario['id']), 'iat': ahora, 'exp': ahora + 8 * 3600,
        'nonce': secrets.token_hex(8),
        'revision': hashlib.sha256(str(usuario.get('password', '')).encode()).hexdigest()[:24],
    }
    texto = _b64(json.dumps(datos, separators=(',', ':'), sort_keys=True).encode())
    firma = _b64(hmac.new(_clave(), texto.encode('ascii'), hashlib.sha256).digest())
    return texto + '.' + firma


def solamente_admin(authorization: str | None = Header(None)) -> dict:
    if not authorization or not authorization.startswith('Bearer '):
        raise HTTPException(status_code=401, detail='Iniciá sesión como administrador')
    try:
        datos, firma = authorization[7:].split('.', 1)
        esperado = _b64(hmac.new(_clave(), datos.encode('ascii'), hashlib.sha256).digest())
        if not hmac.compare_digest(firma, esperado):
            raise ValueError('Firma inválida')
        payload = json.loads(base64.urlsafe_b64decode(datos + '=' * (-len(datos) % 4)))
        ahora = int(time.time())
        if int(payload['exp']) < ahora or int(payload['iat']) > ahora + 30:
            raise ValueError('Token vencido')
        admin = next((u for u in leer_registros('usuarios') if int(u.get('id', -1)) == int(payload['id'])), None)
        if (not admin or not admin.get('activo', True) or admin.get('rol') != 'admin'
                or hashlib.sha256(str(admin.get('password', '')).encode()).hexdigest()[:24] != payload.get('revision')):
            raise ValueError('Cuenta no autorizada')
        return {'id': int(admin['id']), 'nombre': str(admin.get('nombre', 'Administrador')), 'rol': 'admin'}
    except (ValueError, KeyError, TypeError, UnicodeError, json.JSONDecodeError):
        raise HTTPException(status_code=401, detail='Sesión administrativa inválida o vencida')
