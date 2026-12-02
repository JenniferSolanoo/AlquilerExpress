# AlquilerExpress | cliente_portal
# Versión: 1.0.0.0
# Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Sesión del cliente, favoritos, reservas y pagos del portal.

"""Favoritos y reservas del portal de clientes, vinculados a la cuenta autenticada."""
from __future__ import annotations

from datetime import datetime
from decimal import Decimal
from typing import Literal
from threading import RLock
from zoneinfo import ZoneInfo

from fastapi import APIRouter, Depends, HTTPException
from pydantic import BaseModel, Field

from app.database.database import leer_registros, guardar_registros, siguiente_id
from app.routers.auth import login as autenticar
from app.routers.alquileres import crear_alquiler
from app.routers.pagos import detalle_pago_cliente, registrar_pago_simulado
from app.schemas.alquilerexpress_schema import LoginRequest, AlquilerCreate
from app.seguridad_cliente import emitir_token_cliente, requerir_cliente

router = APIRouter(prefix="/portal-cliente", tags=["Portal de clientes"])
_LOCK = RLock()
_ACTIVOS = {"activo", "confirmado", "en_curso", "atrasado"}
_ZONA = ZoneInfo("America/Tegucigalpa")


class SolicitudReserva(BaseModel):
    vehiculo_id: int = Field(gt=0)
    fecha_inicio: str
    fecha_fin: str
    ubicacion_recogida: str = Field(default="Tegucigalpa", max_length=100)
    edad_conductor: str = Field(default="25-29", max_length=20)

class PagoCliente(BaseModel):
    monto: Decimal = Field(gt=0, decimal_places=2)
    metodo: Literal["tarjeta_simulada", "transferencia_simulada", "efectivo_simulado"]
    referencia: str = Field(min_length=8, max_length=80)


class PagoMultaCliente(BaseModel):
    metodo: Literal["tarjeta_simulada", "transferencia_simulada", "efectivo_simulado"]
    referencia: str = Field(min_length=8, max_length=80)


@router.post("/reservas/{alquiler_id}/multas/{multa_id}/pagar", status_code=201)
def pagar_multa_cliente(alquiler_id: int, multa_id: int, datos: PagoMultaCliente,
                        cliente: dict = Depends(requerir_cliente)):
    """Pago simulado de una multa: no agrega un segundo cobro a pagos.json."""
    from app.routers.operaciones_alquileres import _MUTEX, ahora_legible, bitacora
    with _MUTEX:
        alquileres = leer_registros("alquileres")
        alquiler = next((a for a in alquileres
                         if int(a.get("id", -1)) == alquiler_id
                         and int(a.get("cliente_id", -1)) == int(cliente["id"])), None)
        if alquiler is None:
            raise HTTPException(status_code=404, detail="Reserva no encontrada")
        if alquiler.get("estado") == "cancelado":
            raise HTTPException(status_code=409, detail="La reserva está cancelada")
        factura = next((f for f in leer_registros("facturas")
                        if int(f.get("alquiler_id", -1)) == alquiler_id), None)
        if not factura or factura.get("estado_pago") == "anulada":
            raise HTTPException(status_code=409, detail="La factura no admite pagos")
        multa = next((m for m in alquiler.get("multas", [])
                      if int(m.get("id", -1)) == multa_id), None)
        if multa is None or multa.get("anulada"):
            raise HTTPException(status_code=404, detail="Multa no encontrada")
        if float(multa.get("monto", 0)) <= 0:
            raise HTTPException(status_code=409, detail="La multa no tiene un importe válido")
        if multa.get("pagada"):
            if (multa.get("pago_referencia") == datos.referencia
                    and multa.get("metodo_pago") == datos.metodo):
                return {"multa_id": multa_id, "estado": "pagada", "repetido": True}
            raise HTTPException(status_code=409, detail="Esta multa ya está pagada")
        multa.update({"pagada": True, "fecha_pago": ahora_legible(),
                      "metodo_pago": datos.metodo, "pago_referencia": datos.referencia,
                      "pagado_por_cliente": int(cliente["id"])})
        guardar_registros("alquileres", alquileres)
        bitacora(alquiler_id, "multa_pagada_simulada_cliente",
                 {"id": int(cliente["id"]), "rol": "cliente",
                  "nombre": str(cliente.get("nombre", "Cliente"))},
                 {"multa_id": multa_id, "monto": multa["monto"]})
        return {"multa_id": multa_id, "estado": "pagada", "repetido": False}


@router.get("/reservas/{alquiler_id}/pagos")
def consultar_pagos(alquiler_id: int, cliente: dict = Depends(requerir_cliente)):
    return detalle_pago_cliente(alquiler_id, int(cliente["id"]))


@router.post("/reservas/{alquiler_id}/pagos", status_code=201)
def pagar_reserva(alquiler_id: int, datos: PagoCliente, cliente: dict = Depends(requerir_cliente)):
    detalle = detalle_pago_cliente(alquiler_id, int(cliente["id"]))
    factura_id = int(detalle["factura"]["id"])
    resultado = registrar_pago_simulado(
        factura_id, datos.monto, datos.metodo,
        {"id": int(cliente["id"]), "rol": "cliente"},
        cliente_id=int(cliente["id"]), referencia=datos.referencia,
    )
    return {"pago": resultado["pago"], "saldo": resultado["saldo"],
            "numero_factura": resultado["factura"].get("numero", "")}


def _lista_ids(registros: list[dict], cliente_id: int) -> list[int]:
    registro = next((x for x in registros if int(x.get("cliente_id", -1)) == cliente_id), None)
    return [int(v) for v in (registro or {}).get("vehiculo_ids", [])]


def _guardar_favoritos(cliente_id: int, ids: list[int]) -> None:
    registros = leer_registros("favoritos_clientes")
    indice = next((i for i, x in enumerate(registros)
                   if int(x.get("cliente_id", -1)) == cliente_id), None)
    nuevo = {"cliente_id": cliente_id, "vehiculo_ids": sorted(set(ids))}
    if indice is None:
        registros.append(nuevo)
    else:
        registros[indice] = nuevo
    guardar_registros("favoritos_clientes", registros)


def _fecha(valor: str) -> datetime:
    try:
        fecha = datetime.fromisoformat(valor.replace("Z", "+00:00"))
        return fecha.replace(tzinfo=_ZONA) if fecha.tzinfo is None else fecha.astimezone(_ZONA)
    except (ValueError, TypeError):
        raise HTTPException(status_code=422, detail="Usá fechas válidas para la reserva")


@router.post("/iniciar-sesion")
# Comprueba credenciales antes de emitir la sesión del cliente.
def iniciar_sesion(datos: LoginRequest):
    resultado = autenticar(datos)
    if resultado.get("tipo") != "cliente":
        raise HTTPException(status_code=403, detail="Ingresá desde el portal de administradores")
    cliente = next((c for c in leer_registros("clientes")
                    if int(c.get("id", -1)) == int(resultado["datos"]["id"])), None)
    if not cliente:
        raise HTTPException(status_code=401, detail="No se encontró el cliente")
    return {**resultado, "token_cliente": emitir_token_cliente(cliente)}


@router.get("/favoritos")
def favoritos(cliente: dict = Depends(requerir_cliente)):
    ids = _lista_ids(leer_registros("favoritos_clientes"), int(cliente["id"]))
    ocupados = {int(a["vehiculo_id"]) for a in leer_registros("alquileres")
                if a.get("estado") in _ACTIVOS and a.get("vehiculo_id") is not None}
    vehiculos = {int(v["id"]): ({**v, "disponible": False, "estado": "alquilado"}
                                if int(v["id"]) in ocupados else v)
                for v in leer_registros("vehiculos")}
    # Conserva favoritos aunque el automóvil ya no esté disponible.
    return {"ids": ids, "vehiculos": [vehiculos[i] for i in ids if i in vehiculos]}


@router.put("/favoritos/{vehiculo_id}")
def agregar_favorito(vehiculo_id: int, cliente: dict = Depends(requerir_cliente)):
    if not any(int(v["id"]) == vehiculo_id for v in leer_registros("vehiculos")):
        raise HTTPException(status_code=404, detail="Vehículo no encontrado")
    with _LOCK:
        ids = _lista_ids(leer_registros("favoritos_clientes"), int(cliente["id"]))
        _guardar_favoritos(int(cliente["id"]), [*ids, vehiculo_id])
    return {"ids": sorted(set([*ids, vehiculo_id])), "favorito": True}


@router.delete("/favoritos/{vehiculo_id}")
def quitar_favorito(vehiculo_id: int, cliente: dict = Depends(requerir_cliente)):
    with _LOCK:
        ids = _lista_ids(leer_registros("favoritos_clientes"), int(cliente["id"]))
        ids = [i for i in ids if i != vehiculo_id]
        _guardar_favoritos(int(cliente["id"]), ids)
    return {"ids": ids, "favorito": False}


def _resumen_reserva(alquiler: dict, vehiculos: dict[int, dict], facturas: dict[int, dict]) -> dict:
    id_vehiculo = int(alquiler.get("vehiculo_id", 0))
    vehiculo = vehiculos.get(id_vehiculo, {})
    factura = facturas.get(int(alquiler["id"]))
    resumen_factura = None if not factura else {
        "numero": factura.get("numero"),
        "id": factura.get("id"),
        "total": factura.get("total", 0),
        "estado_pago": factura.get("estado_pago", "pendiente"),
    }
    return {
        "id": alquiler["id"], "vehiculo_id": id_vehiculo,
        "vehiculo": {"marca": vehiculo.get("marca", ""), "modelo": vehiculo.get("modelo", ""),
                     "placa": vehiculo.get("placa", ""), "imagen": vehiculo.get("imagen", ""),
                     "capacidad_personas": vehiculo.get("capacidad_personas")},
        "fecha_inicio": alquiler.get("fecha_inicio", ""),
        "fecha_fin": alquiler.get("fecha_fin", ""),
        "fecha_entrega_real": alquiler.get("fecha_entrega_real"),
        "fecha_devolucion_real": alquiler.get("fecha_devolucion_real"),
        "dias": alquiler.get("dias", 0), "estado": alquiler.get("estado", "confirmado"),
        "total": alquiler.get("total", 0), "factura": resumen_factura,
        "multas": [{"id": m.get("id"), "monto": m.get("monto", 0),
                    "pagada": bool(m.get("pagada")), "anulada": bool(m.get("anulada"))}
                   for m in alquiler.get("multas", [])],
    }


@router.get("/reservas")
def mis_reservas(cliente: dict = Depends(requerir_cliente)):
    vehiculos = {int(v["id"]): v for v in leer_registros("vehiculos")}
    facturas = {int(f["alquiler_id"]): f for f in leer_registros("facturas") if f.get("alquiler_id") is not None}
    alquileres = [a for a in leer_registros("alquileres")
                 if int(a.get("cliente_id", -1)) == int(cliente["id"])]
    return [_resumen_reserva(a, vehiculos, facturas)
            for a in sorted(alquileres, key=lambda a: int(a.get("id", 0)), reverse=True)]


@router.post("/reservas", status_code=201)
# Registra una reserva vinculada a la cuenta autenticada.
def reservar(datos: SolicitudReserva, cliente: dict = Depends(requerir_cliente)):
    inicio = _fecha(datos.fecha_inicio)
    fin = _fecha(datos.fecha_fin)
    dias = (fin.date() - inicio.date()).days
    if dias <= 0 or fin <= inicio:
        raise HTTPException(status_code=422, detail="La devolución debe ser al menos al día siguiente")
    if inicio < datetime.now(_ZONA):
        raise HTTPException(status_code=422, detail="La fecha de recogida no puede estar en el pasado")
    with _LOCK:
        return crear_alquiler(AlquilerCreate(
            cliente_id=int(cliente["id"]), vehiculo_id=datos.vehiculo_id,
            dias=dias, fecha_inicio=datos.fecha_inicio,
            fecha_fin=datos.fecha_fin, ubicacion_recogida=datos.ubicacion_recogida,
            edad_conductor=datos.edad_conductor,
        ))


@router.patch("/reservas/{alquiler_id}/cancelar")
def cancelar_reserva(alquiler_id: int, cliente: dict = Depends(requerir_cliente)):
    with _LOCK:
        alquileres = leer_registros("alquileres")
        alquiler = next((a for a in alquileres if int(a.get("id", -1)) == alquiler_id), None)
        if not alquiler or int(alquiler.get("cliente_id", -1)) != int(cliente["id"]):
            raise HTTPException(status_code=404, detail="Reserva no encontrada")
        if alquiler.get("estado") not in ("confirmado", "activo") or alquiler.get("fecha_entrega_real"):
            raise HTTPException(status_code=409, detail="Solo podés cancelar reservas sin entrega")
        if _fecha(alquiler["fecha_inicio"]) <= datetime.now(_ZONA):
            raise HTTPException(status_code=409, detail="La fecha de recogida ya comenzó; contactá al administrador")
        facturas = leer_registros("facturas")
        factura = next((f for f in facturas if int(f.get("alquiler_id", -1)) == alquiler_id), None)
        if factura and (str(factura.get("estado_pago", "pendiente")).lower() not in ("pendiente", "sin_pagar")
                        or any(int(p.get("factura_id", -1)) == int(factura["id"])
                               for p in leer_registros("pagos"))):
            raise HTTPException(status_code=409, detail="Hay pagos registrados; solicitá la cancelación al administrador")
        alquiler["estado"] = "cancelado"
        alquiler["cancelado_por"] = "cliente"
        alquiler["fecha_cancelacion"] = datetime.now(_ZONA).isoformat(timespec="seconds")
        guardar_registros("alquileres", alquileres)
        if factura:
            factura["estado_pago"] = "anulada"
            factura["estado"] = "anulada"
            guardar_registros("facturas", facturas)
        vehiculos = leer_registros("vehiculos")
        ocupado = any(int(a.get("vehiculo_id", -1)) == int(alquiler["vehiculo_id"])
                      and int(a.get("id", -1)) != alquiler_id and a.get("estado") in _ACTIVOS
                      for a in alquileres)
        for v in vehiculos:
            if int(v.get("id", -1)) == int(alquiler["vehiculo_id"]):
                if not ocupado:
                    v["estado"], v["disponible"] = "disponible", True
                guardar_registros("vehiculos", vehiculos)
                break
        eventos = leer_registros("alquiler_eventos")
        eventos.append({"id": siguiente_id(eventos), "alquiler_id": alquiler_id,
                        "accion": "cancelado_cliente", "actor_id": int(cliente["id"]),
                        "actor_rol": "cliente", "actor_nombre": cliente.get("nombre", "Cliente"),
                        "fecha": datetime.now(_ZONA).isoformat(timespec="seconds"), "detalle": {}})
        guardar_registros("alquiler_eventos", eventos)
        return {"mensaje": "Reserva cancelada", "estado": "cancelado"}
