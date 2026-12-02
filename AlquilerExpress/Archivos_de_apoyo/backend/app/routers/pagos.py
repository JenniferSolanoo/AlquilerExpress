"""Pagos de demostración contra el saldo de las facturas, sin pasarela bancaria."""
from datetime import datetime
from fastapi import APIRouter, Depends, HTTPException
from app.database.database import guardar_registros, leer_registros, siguiente_id
from app.schemas.alquilerexpress_schema import PagoCreate
from app.seguridad_operaciones import solamente_admin

router = APIRouter(prefix='/pagos', tags=['Pagos'])


@router.get('/', dependencies=[Depends(solamente_admin)])
def listar_pagos():
    return leer_registros('pagos')


@router.post('/', status_code=201)
def registrar_pago(data: PagoCreate, actor: dict = Depends(solamente_admin)):
    facturas = leer_registros('facturas')
    factura = next((f for f in facturas if int(f.get('id', -1)) == data.factura_id), None)
    if factura is None:
        raise HTTPException(404, 'Factura no encontrada')
    if factura.get('estado_pago') == 'anulada':
        raise HTTPException(409, 'No se aceptan pagos de facturas anuladas')
    if factura.get('estado_pago') == 'pagada':
        raise HTTPException(409, 'La factura ya está marcada como pagada')
    if data.monto <= 0 or data.monto > 1_000_000:
        raise HTTPException(400, 'El monto debe ser mayor que cero y no exceder L 1,000,000')
    if data.metodo not in ('efectivo_simulado', 'transferencia_simulada', 'tarjeta_simulada'):
        raise HTTPException(400, 'Método de pago inválido')

    pagos = leer_registros('pagos')
    recibido = round(sum(float(p.get('monto', 0)) for p in pagos if int(p.get('factura_id', -1)) == data.factura_id), 2)
    total = round(float(factura.get('total', 0)), 2)
    saldo = round(total - recibido, 2)
    monto = round(float(data.monto), 2)
    if saldo <= 0:
        raise HTTPException(409, 'La factura ya está pagada')
    if monto > saldo + 0.001:
        raise HTTPException(409, f'El pago supera el saldo disponible de L {saldo:.2f}')
    pago = {
        'id': siguiente_id(pagos), 'factura_id': data.factura_id,
        'monto': monto, 'metodo': data.metodo, 'estado': 'pagado_simulado',
        'fecha': datetime.now().strftime('%Y-%m-%d %H:%M:%S'),
        'registrado_por': actor['id'],
    }
    pagos.append(pago)
    factura['estado_pago'] = 'pagada' if round(recibido + monto, 2) >= total else 'parcial'
    guardar_registros('pagos', pagos)
    guardar_registros('facturas', facturas)
    return {'pago': pago, 'factura': factura, 'saldo': max(0, round(total - recibido - monto, 2))}
