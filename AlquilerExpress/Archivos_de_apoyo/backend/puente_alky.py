#!/usr/bin/env python3
# AlquilerExpress | puente_alky
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Servicio auxiliar de consulta pública para el asistente de vehículos.

"""Puente PÚBLICO, EXCLUSIVAMENTE DE LECTURA, para el asistente Alky.

Poner este archivo en Archivos_de_apoyo/backend/ y ejecutar:
    python puente_alky.py

Escucha solo en 127.0.0.1:8001. Diseñado para túnel HTTPS a puerto 8001.
NO expone el FastAPI principal del puerto 8000.
"""
from __future__ import annotations

import json
import math
import os
from datetime import datetime, timezone
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urlsplit

PUERTO = int(os.environ.get("ALKY_PUERTO", "8001"))
RUTA_DATOS = Path(__file__).resolve().parent / "app" / "database" / "data"
MAX_PUBLICADOS = 150
ESTADOS_INACTIVOS = {"alquilado", "fuera_servicio", "fuera de servicio", "mantenimiento", "reservado", "inactivo", "no_disponible"}


def _leer_lista(nombre: str) -> list[dict]:
    ruta = RUTA_DATOS / f"{nombre}.json"
    if not ruta.exists():
        if nombre == "alquileres":
            return []
        raise FileNotFoundError("No se encontró vehiculos.json en la carpeta del backend.")
    data = json.loads(ruta.read_text(encoding="utf-8-sig"))
    if not isinstance(data, list):
        raise ValueError(f"Formato incorrecto de {nombre}.json")
    return [fila for fila in data if isinstance(fila, dict)]


def _texto(valor, tope=100) -> str:
    return str(valor or "").strip()[:tope]


def _entero(valor, minimo=1, maximo=100):
    try:
        if isinstance(valor, bool):
            return None
        n = int(valor)
        return n if minimo <= n <= maximo else None
    except (ValueError, TypeError, OverflowError):
        return None


def _dinero(valor):
    try:
        n = float(valor)
        return round(n, 2) if math.isfinite(n) and n >= 0 else None
    except (ValueError, TypeError, OverflowError):
        return None


def construir_respuesta() -> dict:
    """Consulta en cada GET el inventario real. No devuelve IDs ni placas."""
    vehiculos = _leer_lista("vehiculos")
    alquileres = _leer_lista("alquileres")
    ocupados = {
        str(a.get("vehiculo_id"))
        for a in alquileres
        if _texto(a.get("estado"), 30).lower() == "activo"
        and a.get("vehiculo_id") is not None
    }

    publicos = []
    for v in vehiculos:
        marca, modelo = _texto(v.get("marca"), 70), _texto(v.get("modelo"), 70)
        if not marca or not modelo:
            continue
        estado = _texto(v.get("estado"), 35).lower()
        ocupado = str(v.get("id")) in ocupados or estado == "alquilado"
        fuera_servicio = estado in ESTADOS_INACTIVOS or v.get("disponible") is False
        disponible = not ocupado and not fuera_servicio
        publicos.append({
            "marca": marca,
            "modelo": modelo,
            "anio": _entero(v.get("anio"), 1950, 2100),
            "categoria": _texto(v.get("categoria"), 70),
            "capacidad_personas": _entero(v.get("capacidad_personas", v.get("pasajeros")), 2, 18),
            "precio_dia_hnl": _dinero(v.get("precio_dia")),
            "ciudad": _texto(v.get("ubicacion"), 70),
            "descripcion": _texto(v.get("descripcion"), 240),
            "disponible_ahora": disponible,
        })

    # No revelar una cantidad ilimitada de datos por una sola solicitud.
    publicos = publicos[:MAX_PUBLICADOS]
    return {
        "plataforma": "AlquilerExpress",
        "asistente": "Alky",
        "uso": "Información pública de demostración académica",
        "consultado_en_utc": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        "moneda": "HNL",
        "actualizacion": "Datos leídos del inventario local en cada solicitud; sin subir archivos.",
        "nota_disponibilidad": "Disponibilidad actual registrada, no garantía para fechas futuras. Confirmar en la plataforma antes de reservar.",
        "servicios": [
            "Consulta de vehículos, capacidad de pasajeros, ciudad, precio por día y características.",
            "Reservas y alquileres simulados dentro de la plataforma académica.",
            "Registro e inicio de sesión de clientes en el portal.",
            "Recuperación de contraseña disponible en el portal cuando el correo está configurado.",
            "Facturación simulada según las operaciones de alquiler.",
        ],
        "vehiculos": publicos,
        "numero_vehiculos_publicados": len(publicos),
    }


class Manejador(BaseHTTPRequestHandler):
    server_version = "AlkyPuente/1.0"
    sys_version = ""

    def enviar(self, estado: int, contenido: dict):
        cuerpo = json.dumps(contenido, ensure_ascii=False, separators=(",", ":")).encode("utf-8")
        self.send_response(estado)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(cuerpo)))
        self.send_header("Cache-Control", "no-store")
        self.send_header("X-Content-Type-Options", "nosniff")
        self.end_headers()
        self.wfile.write(cuerpo)

    def do_GET(self):
        ruta = urlsplit(self.path).path
        if ruta == "/alky/info":
            try:
                self.enviar(200, construir_respuesta())
            except (OSError, ValueError, json.JSONDecodeError):
                # Nunca devolver rutas internas, contraseñas ni trazas al exterior.
                self.enviar(503, {"error": "Catálogo temporalmente no disponible."})
        elif ruta == "/alky/salud":
            self.enviar(200, {"estado": "activo", "tipo": "solo_lectura"})
        else:
            self.enviar(404, {"error": "Ruta no disponible."})

    def do_POST(self): self.enviar(405, {"error": "Operación no permitida."})
    def do_PUT(self): self.enviar(405, {"error": "Operación no permitida."})
    def do_PATCH(self): self.enviar(405, {"error": "Operación no permitida."})
    def do_DELETE(self): self.enviar(405, {"error": "Operación no permitida."})

    def log_message(self, fmt, *args):
        # Omite posibles cadenas privadas que pudieran llegar como parámetros.
        pass


if __name__ == "__main__":
    if not (RUTA_DATOS / "vehiculos.json").exists():
        print(f"ERROR: no encuentro vehiculos.json en: {RUTA_DATOS}")
        print("Colocá puente_alky.py en la carpeta backend, junto a la carpeta app.")
        raise SystemExit(1)
    print("Puente de Alky iniciado: http://127.0.0.1:%s/alky/info" % PUERTO)
    print("Solo devuelve información pública de vehículos y servicios. Presioná Ctrl+C para detenerlo.")
    ThreadingHTTPServer(("127.0.0.1", PUERTO), Manejador).serve_forever()
