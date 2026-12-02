# AlquilerExpress | pagos
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Registro y consulta de pagos simulados.

"""Registro compartido de pagos de demostración de clientes y administradores."""
from datetime import datetime
from decimal import Decimal, InvalidOperation, ROUND_HALF_UP
from threading import RLock
from fastapi import APIRouter, Depends, HTTPException

from app.database.database import guardar_registros, leer_registros, siguiente_id
from app.schemas.alquilerexpress_schema import PagoCreate
from app.seguridad_operaciones import solamente_admin

router = APIRouter(prefix="/pagos", tags=["Pagos"])
_LOCK_PAGOS = RLock()
_METODOS = {"efectivo_simulado", "transferencia_simulada", "tarjeta_simulada"}


def _centavos(valor) -> int:
    """Convierte valores monetarios a centavos para evitar errores de flotantes."""
    try:
        decimal = Decimal(str(valor))
        if not decimal.is_finite() or decimal < 0 or decimal.as_tuple().exponent < -2:
            raise ValueError("Importe inválido")
        return int((decimal * 100).to_integral_exact(rounding=ROUND_HALF_UP))
    except (InvalidOperation, ValueError, TypeError):
        raise HTTPException(status_code=422, detail="El monto debe tener hasta dos decimales")


def _resumen(factura: dict, pagos: list[dict]) -> dict:
    total = _centavos(factura.get("total", 0))
    abonado = sum(_centavos(p.get("monto", 0)) for p in pagos)
    return {"total": total / 100, "abonado": abonado / 100,
            "saldo": max(0, total - abonado) / 100}


def _detalle_multas(alquiler: dict) -> list[dict]:
    """Presentación inmutable de multas vigentes; nunca modifica el alquiler."""
    return [
        {"id": int(m["id"]), "motivo": str(m.get("motivo", "Multa")),
         "monto": round(float(m.get("monto", 0)), 2),
         "pagada": bool(m.get("pagada")),
         "fecha": str(m.get("fecha", "")),
         "fecha_pago": str(m.get("fecha_pago", "")),
         "metodo_pago": str(m.get("metodo_pago", ""))}
        for m in alquiler.get("multas", [])
        if not m.get("anulada")
    ]


def resumen_general(factura: dict, pagos: list[dict], alquiler: dict) -> dict:
    """Función pura: combina la factura base y multas sin duplicar sus pagos.

    Los pagos del alquiler viven en `pagos.json`; los de multas se identifican
    con `multas[].pagada` dentro del alquiler, igual que en Facturas de admin.
    """
    base = _centavos(factura.get("total", 0))
    subtotal = _centavos(factura.get("subtotal", round(base / 100 - float(factura.get("impuesto", 0)), 2)))
    impuesto = _centavos(factura.get("impuesto", 0))
    abonado_alquiler = sum(_centavos(p.get("monto", 0)) for p in pagos)
    multas = _detalle_multas(alquiler)
    multas_total = sum(_centavos(m["monto"]) for m in multas)
    multas_cobradas = sum(_centavos(m["monto"]) for m in multas if m["pagada"])
    saldo_alquiler = max(0, base - abonado_alquiler)
    saldo_multas = multas_total - multas_cobradas
    total = base + multas_total
    abonado = abonado_alquiler + multas_cobradas
    saldo = saldo_alquiler + saldo_multas
    if factura.get("estado_pago") == "anulada":
        estado = "anulada"
    elif saldo <= 0:
        estado = "pagada"
    elif abonado > 0:
        estado = "parcial"
    else:
        estado = "pendiente"
    return {
        "subtotal": subtotal / 100, "impuesto": impuesto / 100,
        "total_alquiler": base / 100, "total_multas": multas_total / 100,
        "multas_cobradas": multas_cobradas / 100,
        "multas_pendientes": saldo_multas / 100,
        "total": total / 100, "abonado_alquiler": abonado_alquiler / 100,
        "abonado": abonado / 100, "saldo_alquiler": saldo_alquiler / 100,
        "saldo_multas": saldo_multas / 100, "saldo": saldo / 100,
        "estado_pago": estado, "estado_pago_alquiler": factura.get("estado_pago", "pendiente"),
        "multas": multas,
    }


def detalle_pago_cliente(alquiler_id: int, cliente_id: int) -> dict:
    """Resumen consolidado accesible únicamente al titular de la reserva."""
    alquiler = next((a for a in leer_registros("alquileres")
                     if int(a.get("id", -1)) == alquiler_id
                     and int(a.get("cliente_id", -1)) == cliente_id), None)
    if alquiler is None:
        raise HTTPException(status_code=404, detail="Reserva no encontrada")
    factura = next((f for f in leer_registros("facturas")
                    if int(f.get("alquiler_id", -1)) == alquiler_id), None)
    if factura is None:
        raise HTTPException(status_code=404, detail="Esta reserva aún no tiene factura")
    pagos = [x for x in leer_registros("pagos") if int(x.get("factura_id", -1)) == int(factura["id"])]
    resumen = resumen_general(factura, pagos, alquiler)
    return {
        "factura": {"id": factura["id"], "numero": factura.get("numero", ""),
                    **{k: v for k, v in resumen.items() if k != "multas"}},
        "multas": resumen["multas"],
        "pagos": [{"id": x["id"], "monto": x.get("monto", 0), "fecha": x.get("fecha", ""),
                   "metodo": x.get("metodo", ""), "referencia": x.get("referencia", "")}
                  for x in pagos],
        "permite_pago": (alquiler.get("estado") != "cancelado"
                         and factura.get("estado_pago") != "anulada"
                         and resumen["saldo"] > 0),
    }


def registrar_pago_simulado(factura_id: int, monto, metodo: str, actor: dict,
                             *, cliente_id: int | None = None, referencia: str | None = None) -> dict:
    """Aplica un único pago, valida saldo y evita repetir la misma referencia."""
    with _LOCK_PAGOS:
        facturas = leer_registros("facturas")
        factura = next((f for f in facturas if int(f.get("id", -1)) == factura_id), None)
        # No revelar facturas ajenas a otro cliente.
        if factura is None or (cliente_id is not None and
            int(factura.get("cliente", {}).get("id", -1)) != cliente_id):
            raise HTTPException(status_code=404, detail="Factura no encontrada")
        alquiler = next((a for a in leer_registros("alquileres")
                         if int(a.get("id", -1)) == int(factura.get("alquiler_id", -1))), None)
        if cliente_id is not None and (not alquiler or
                int(alquiler.get("cliente_id", -1)) != cliente_id):
            raise HTTPException(status_code=404, detail="Reserva no encontrada")
        if factura.get("estado_pago") == "anulada" or (alquiler and alquiler.get("estado") == "cancelado"):
            raise HTTPException(status_code=409, detail="No se admiten pagos para una reserva cancelada")
        if metodo not in _METODOS:
            raise HTTPException(status_code=422, detail="Método de pago simulado inválido")
        centavos = _centavos(monto)
        if centavos < 1 or centavos > 100_000_000:
            raise HTTPException(status_code=422, detail="El monto debe estar entre L 0.01 y L 1,000,000")
        pagos = leer_registros("pagos")
        if referencia:
            repetido = next((x for x in pagos if int(x.get("factura_id", -1)) == factura_id
                             and x.get("referencia") == referencia), None)
            if repetido is not None:
                if (_centavos(repetido.get("monto", 0)) != centavos
                        or repetido.get("metodo") != metodo):
                    raise HTTPException(status_code=409, detail="La referencia ya corresponde a otro pago")
                return {"pago": repetido, "factura": factura,
                        "saldo": _resumen(factura, [p for p in pagos if int(p.get("factura_id", -1)) == factura_id])["saldo"]}
        pagos_factura = [x for x in pagos if int(x.get("factura_id", -1)) == factura_id]
        resumen = _resumen(factura, pagos_factura)
        saldo = round(resumen["saldo"] * 100)
        if factura.get("estado_pago") == "pagada" or saldo <= 0:
            raise HTTPException(status_code=409, detail="La factura ya está pagada")
        if centavos > saldo:
            raise HTTPException(status_code=409, detail=f"El pago supera el saldo de L {saldo / 100:.2f}")
        pago = {
            "id": siguiente_id(pagos), "factura_id": factura_id,
            "monto": centavos / 100, "metodo": metodo, "estado": "pagado_simulado",
            "fecha": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
            "registrado_por": actor["id"], "rol_registro": actor.get("rol", "cliente"),
        }
        if referencia:
            pago["referencia"] = referencia
        pagos.append(pago)
        factura["estado_pago"] = "pagada" if centavos == saldo else "parcial"
        guardar_registros("pagos", pagos)
        guardar_registros("facturas", facturas)
        return {"pago": pago, "factura": factura, "saldo": (saldo - centavos) / 100}


@router.get("/", dependencies=[Depends(solamente_admin)])
def listar_pagos():
    return leer_registros("pagos")


@router.post("/", status_code=201)
def registrar_pago(data: PagoCreate, actor: dict = Depends(solamente_admin)):
    return registrar_pago_simulado(data.factura_id, data.monto, data.metodo, actor)
