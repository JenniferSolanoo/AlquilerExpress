# AlquilerExpress | seguridad_gestion
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Control de autorización del módulo de gestión de usuarios.

"""Autorización temporal independiente para el CRUD administrativo local.

Es una capa para la demostración universitaria, no un sistema IAM de producción.
"""
from __future__ import annotations

import json
import secrets
import time
from pathlib import Path

from fastapi import Header, HTTPException, Request
from pydantic import BaseModel, Field

from app.models.usuario import Usuario

CONFIG = Path(__file__).resolve().parent.parent / 'config_gestion.local.json'
PERIODO = 8 * 60
_tokens: dict[str, float] = {}
_intentos: dict[str, list[float]] = {}


class SolicitudClave(BaseModel):
    clave: str = Field(min_length=1, max_length=256)


def desbloquear(clave: str, request: Request) -> dict:
    if not CONFIG.is_file():
        raise HTTPException(503, 'Primero configurá la clave de gestión con configurar_clave_gestion.py')
    ip = request.client.host if request.client else 'desconocida'
    ahora = time.monotonic()
    recientes = [t for t in _intentos.get(ip, []) if ahora - t < 60]
    if len(recientes) >= 5:
        raise HTTPException(429, 'Demasiados intentos. Probá nuevamente en un minuto.')
    try:
        config = json.loads(CONFIG.read_text(encoding='utf-8'))
        valor = str(config['clave_hash'])
    except (OSError, ValueError, KeyError, TypeError):
        raise HTTPException(503, 'La configuración local de gestión es inválida')
    if not Usuario.comprobar_clave(clave, valor):
        recientes.append(ahora)
        _intentos[ip] = recientes
        raise HTTPException(401, 'Clave de gestión incorrecta')
    _intentos.pop(ip, None)
    for k, v in list(_tokens.items()):
        if v < ahora:
            _tokens.pop(k, None)
    token = secrets.token_urlsafe(32)
    _tokens[token] = ahora + PERIODO
    return {'token': token, 'vence_en_segundos': PERIODO}


def exigir_gestion(x_admin_gestion_token: str | None = Header(None, alias='X-Admin-Gestion-Token')) -> None:
    ahora = time.monotonic()
    if not x_admin_gestion_token or _tokens.get(x_admin_gestion_token, 0) <= ahora:
        raise HTTPException(401, 'Gestión bloqueada. Ingresá nuevamente la clave especial.')
