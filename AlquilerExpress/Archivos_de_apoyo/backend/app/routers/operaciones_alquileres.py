# AlquilerExpress | operaciones_alquileres
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Seguimiento de entregas, devoluciones, multas y bitácora.

"""Gestor interno de alquileres con bitácora, control de acceso administrativo y ajustes.

Los alquileres existentes se conservan; 'activo' anterior se considera legado.
Las multas NO se cobran automáticamente: las reglas deben ser aprobadas por admin.
"""
from __future__ import annotations
import math
import threading
from datetime import datetime, timedelta, timezone
from pathlib import Path
from fastapi import APIRouter, Depends, HTTPException
from pydantic import BaseModel, Field
from app.database.database import leer_registros, guardar_registros, siguiente_id
from app.schemas.alquilerexpress_schema import AlquilerCreate
from app.seguridad_operaciones import solamente_admin
from app.routers.alquileres import crear_alquiler

router = APIRouter(prefix='/operaciones-alquileres', tags=['Operaciones de alquileres'])
_MUTEX = threading.RLock()
_TZ = timezone(timedelta(hours=-6))
_ACTIVOS = {'activo', 'confirmado', 'en_curso', 'atrasado'}


def momento() -> datetime:
    return datetime.now(_TZ)


def parse_fecha(valor: str, *, fin=False) -> datetime:
    try:
        valor = valor.strip().replace('Z', '+00:00')
        if len(valor) == 10:
            dt = datetime.fromisoformat(valor + ('T23:59:59' if fin else 'T00:00:00'))
        else:
            dt = datetime.fromisoformat(valor)
        return dt.replace(tzinfo=_TZ) if dt.tzinfo is None else dt.astimezone(_TZ)
    except (ValueError, TypeError):
        raise HTTPException(422, 'Fecha incorrecta; usá AAAA-MM-DD o fecha ISO')


def ahora_legible() -> str:
    return momento().isoformat(timespec='seconds')


def buscar(registros: list[dict], identificador: int) -> tuple[int, dict]:
    for i, a in enumerate(registros):
        if int(a.get('id', 0)) == identificador:
            return i, a
    raise HTTPException(404, 'Alquiler no encontrado')


# Conserva un registro de las acciones realizadas sobre cada alquiler.
def bitacora(alquiler_id: int, accion: str, actor: dict, detalle: dict | None = None) -> None:
    registros = leer_registros('alquiler_eventos')
    registros.append({'id': siguiente_id(registros), 'alquiler_id': alquiler_id,
        'accion': accion, 'actor_id': actor['id'], 'actor_rol': actor['rol'],
        'actor_nombre': actor['nombre'], 'fecha': ahora_legible(), 'detalle': detalle or {}})
    guardar_registros('alquiler_eventos', registros)


def liberar_vehiculo(vehiculo_id: int, alquiler_id: int) -> None:
    ocupacion = any(int(a.get('vehiculo_id', 0)) == vehiculo_id and int(a.get('id', 0)) != alquiler_id
                    and a.get('estado') in _ACTIVOS for a in leer_registros('alquileres'))
    vehiculos = leer_registros('vehiculos')
    for v in vehiculos:
        if int(v.get('id', 0)) == vehiculo_id:
            v.pop('stock', None)
            # Liberar la placa solamente si no hay otra reserva activa.
            v['estado'] = 'alquilado' if ocupacion else 'disponible'
            v['disponible'] = not ocupacion
            guardar_registros('vehiculos', vehiculos)
            break



def precio_original(a: dict) -> float:
    if a.get('precio_dia') is not None:
        return float(a['precio_dia'])
    factura = next((f for f in leer_registros('facturas') if int(f.get('alquiler_id', -1)) == int(a.get('id', -1))), None)
    if factura and factura.get('detalle'):
        return float(factura['detalle'][0].get('precio_unitario', 0))
    vehiculo = next((v for v in leer_registros('vehiculos') if int(v.get('id', 0)) == int(a.get('vehiculo_id', 0))), {})
    return float(vehiculo.get('precio_dia', 0))

def info(a: dict) -> dict:
    vehiculo = next((v for v in leer_registros('vehiculos') if int(v.get('id', 0)) == int(a.get('vehiculo_id', 0))), {})
    cliente = next((c for c in leer_registros('clientes') if int(c.get('id', 0)) == int(a.get('cliente_id', 0))), {})
    fin = parse_fecha(str(a.get('fecha_fin')), fin=True)
    estado = str(a.get('estado', 'confirmado'))
    if estado == 'en_curso' and momento() > fin:
        estado = 'atrasado'
    return {**a, 'estado_visual': estado,
        'vehiculo_nombre': ' '.join(str(vehiculo.get(x, '')) for x in ('marca', 'modelo')).strip(),
        'vehiculo_placa': vehiculo.get('placa', ''),
        'precio_dia': precio_original(a),
        'cliente_nombre': ' '.join(str(cliente.get(x, '')) for x in ('nombre', 'apellido')).strip(),
        'cliente_correo': cliente.get('correo', ''),
        'cliente_telefono': cliente.get('telefono', ''),
        'multas_total': round(sum(float(m.get('monto', 0)) for m in a.get('multas', []) if not m.get('anulada')), 2),
        'multas_pendientes': round(sum(float(m.get('monto', 0)) for m in a.get('multas', []) if not m.get('anulada') and not m.get('pagada')), 2)}


class Nota(BaseModel):
    observacion: str = Field(default='', max_length=500)
    fecha_real: str | None = None

class Editar(BaseModel):
    fecha_inicio: str
    fecha_fin: str
    observacion: str = Field(default='', max_length=500)

class Cargo(BaseModel):
    monto: float = Field(gt=0, le=1000000)
    motivo: str = Field(min_length=5, max_length=300)

class Politica(BaseModel):
    porcentaje_multa_dia: float = Field(ge=0, le=100)


def politica() -> dict:
    reg = leer_registros('politicas_alquileres')
    # 0 por defecto: no se inventa un porcentaje que el dueño no aprobó.
    return {'porcentaje_multa_dia': float(reg[0].get('porcentaje_multa_dia', 0)) if reg else 0.0}


@router.get('/', dependencies=[Depends(solamente_admin)])
def listar():
    return [info(a) for a in reversed(leer_registros('alquileres'))]


@router.get('/catalogos', dependencies=[Depends(solamente_admin)])
def catalogos():
    return {
        'clientes': [{'id': c['id'], 'nombre': c.get('nombre',''), 'apellido': c.get('apellido','')}
                     for c in leer_registros('clientes') if c.get('activo', True)],
        'vehiculos': [{'id': v['id'], 'marca': v.get('marca',''), 'modelo': v.get('modelo',''),
                       'precio_dia': v.get('precio_dia', 0), 'disponible': v.get('disponible', False)}
                      for v in leer_registros('vehiculos')]
    }

@router.get('/politica', dependencies=[Depends(solamente_admin)])
def obtener_politica():
    return politica()

@router.put('/politica')
def cambiar_politica(data: Politica, admin: dict = Depends(solamente_admin)):
    guardar_registros('politicas_alquileres', [data.model_dump()])
    bitacora(0, 'politica_multa', admin, data.model_dump())
    return politica()

@router.post('/', status_code=201)
def crear(data: AlquilerCreate, admin: dict = Depends(solamente_admin)):
    if parse_fecha(data.fecha_fin).date() <= parse_fecha(data.fecha_inicio).date():
        raise HTTPException(422, 'La devolución debe ser posterior al inicio')
    with _MUTEX:
        if data.dias != (parse_fecha(data.fecha_fin).date() - parse_fecha(data.fecha_inicio).date()).days:
            raise HTTPException(422, 'El número de días debe coincidir con las fechas')
        result = crear_alquiler(data)
        alquiler = result['alquiler']
        alquiler['estado'] = 'confirmado'
        alquiler['precio_dia'] = float(result['factura']['detalle'][0]['precio_unitario'])
        alquileres = leer_registros('alquileres')
        i, _ = buscar(alquileres, alquiler['id'])
        alquileres[i] = alquiler
        guardar_registros('alquileres', alquileres)
        bitacora(alquiler['id'], 'creado_admin', admin)
        return info(alquiler)

@router.get('/{alquiler_id}', dependencies=[Depends(solamente_admin)])
def detalle(alquiler_id: int):
    _, a = buscar(leer_registros('alquileres'), alquiler_id)
    return {**info(a), 'historial': [e for e in leer_registros('alquiler_eventos') if e.get('alquiler_id') == alquiler_id]}

@router.patch('/{alquiler_id}')
def editar(alquiler_id: int, data: Editar, admin: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        if a.get('estado') not in ('confirmado', 'activo'):
            raise HTTPException(409, 'Solo se puede editar una reserva pendiente de entrega')
        desde, hasta = parse_fecha(data.fecha_inicio), parse_fecha(data.fecha_fin, fin=True)
        if hasta.date() <= desde.date():
            raise HTTPException(422, 'Fechas inválidas')
        # Días basados en fechas calendario para no cobrar fracciones por 23:59.
        dias = max(1, (hasta.date() - desde.date()).days)
        facturas = leer_registros('facturas')
        factura = next((f for f in facturas if int(f.get('alquiler_id', -1)) == alquiler_id), None)
        if factura and str(factura.get('estado_pago', 'pendiente')).lower() in ('pagado', 'pagada', 'parcial'):
            raise HTTPException(409, 'El alquiler ya pagado requiere ajuste supervisado, no edición del total')
        vehiculo = next((v for v in leer_registros('vehiculos') if int(v.get('id',0)) == int(a['vehiculo_id'])), {})
        precio = precio_original(a)
        tasa = (float(factura.get('impuesto', 0)) / float(factura['subtotal'])) if factura and float(factura.get('subtotal', 0)) > 0 else .15
        subtotal = round(precio * dias, 2)
        impuesto = round(subtotal * tasa, 2)
        a.update({'fecha_inicio': data.fecha_inicio, 'fecha_fin': data.fecha_fin,
                  'dias': dias, 'precio_dia': precio, 'total': round(subtotal + impuesto, 2),
                  'observacion': data.observacion})
        if factura:
            factura['subtotal'], factura['impuesto'], factura['total'] = subtotal, impuesto, a['total']
            if factura.get('detalle'):
                factura['detalle'][0]['cantidad'] = dias
                factura['detalle'][0]['precio_unitario'] = precio
                factura['detalle'][0]['importe'] = subtotal
            guardar_registros('facturas', facturas)
        guardar_registros('alquileres', alquileres)
        bitacora(alquiler_id, 'editar_reserva', admin, {'inicio': data.fecha_inicio, 'fin': data.fecha_fin})
        return info(a)

@router.post('/{alquiler_id}/entregar')
def entregar(alquiler_id: int, data: Nota, actor: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        if a.get('estado') not in ('confirmado', 'activo'):
            raise HTTPException(409, 'Esta reserva no está pendiente de entrega')
        fecha_real = parse_fecha(data.fecha_real).isoformat(timespec='seconds') if data.fecha_real else ahora_legible()
        a.update({'estado': 'en_curso', 'fecha_entrega_real': fecha_real})
        guardar_registros('alquileres', alquileres)
        bitacora(alquiler_id, 'entrega', actor, {'observacion': data.observacion, 'fecha': fecha_real})
        return info(a)

@router.post('/{alquiler_id}/no-presentado')
def no_presentado(alquiler_id: int, data: Nota, actor: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        if a.get('estado') not in ('confirmado', 'activo'):
            raise HTTPException(409, 'Solo se puede marcar no presentado antes de entregar el vehículo')
        if not data.observacion.strip():
            raise HTTPException(422, 'Registrá el motivo del no presentado')
        if momento().date() < parse_fecha(str(a['fecha_inicio'])).date():
            raise HTTPException(409, 'No podés registrar no presentado antes de la fecha programada')
        a.update({'estado': 'no_presentado', 'fecha_cierre': ahora_legible()})
        guardar_registros('alquileres', alquileres)
        liberar_vehiculo(int(a['vehiculo_id']), alquiler_id)
        bitacora(alquiler_id, 'no_presentado', actor, {'motivo': data.observacion})
        return info(a)

@router.post('/{alquiler_id}/devolver')
# Procesa la devolución y actualiza el estado del alquiler.
def devolver(alquiler_id: int, data: Nota, actor: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        if a.get('estado') not in ('en_curso', 'atrasado', 'activo'):
            raise HTTPException(409, 'Este alquiler no está en curso o ya fue cerrado')
        fecha = parse_fecha(data.fecha_real) if data.fecha_real else momento()
        inicio = parse_fecha(str(a['fecha_inicio']))
        if fecha < inicio:
            raise HTTPException(422, 'La devolución no puede ser anterior al inicio')
        fin = parse_fecha(str(a['fecha_fin']), fin=True)
        dias_atraso = max(0, (fecha.date() - fin.date()).days)
        dias_anticipados = max(0, (fin.date() - fecha.date()).days)
        clasificacion = 'tardia' if dias_atraso else ('anticipada' if dias_anticipados else 'puntual')
        a.update({'estado': 'devuelto', 'fecha_devolucion_real': fecha.isoformat(timespec='seconds'),
                  'tipo_devolucion': clasificacion, 'dias_atraso': dias_atraso,
                  'dias_anticipados': dias_anticipados})
        porcentaje = politica()['porcentaje_multa_dia']
        if dias_atraso and porcentaje:
            valor = round(dias_atraso * precio_original(a) * porcentaje / 100, 2)
            if valor > 0:
                a.setdefault('multas', []).append({'id': len(a.get('multas', [])) + 1,
                    'monto': valor, 'motivo': f'Atraso de {dias_atraso} día(s) al {porcentaje}% diario',
                    'pagada': False, 'anulada': False, 'fecha': ahora_legible()})
        guardar_registros('alquileres', alquileres)
        liberar_vehiculo(int(a['vehiculo_id']), alquiler_id)
        bitacora(alquiler_id, 'devolucion_' + clasificacion, actor, {'dias_atraso': dias_atraso,
                  'dias_anticipados': dias_anticipados, 'observacion': data.observacion})
        return info(a)

@router.post('/{alquiler_id}/cancelar')
def cancelar(alquiler_id: int, data: Nota, admin: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        if a.get('estado') not in ('confirmado', 'activo'):
            raise HTTPException(409, 'Solo se cancela una reserva sin entregar')
        if not data.observacion.strip():
            raise HTTPException(422, 'Indicá el motivo de cancelación')
        a.update({'estado': 'cancelado', 'fecha_cierre': ahora_legible()})
        guardar_registros('alquileres', alquileres)
        facturas = leer_registros('facturas')
        for f in facturas:
            if int(f.get('alquiler_id', -1)) == alquiler_id and f.get('estado_pago', 'pendiente') == 'pendiente':
                f['estado_pago'] = 'anulada'
                f['motivo_anulacion'] = data.observacion
        guardar_registros('facturas', facturas)
        liberar_vehiculo(int(a['vehiculo_id']), alquiler_id)
        bitacora(alquiler_id, 'cancelacion', admin, {'motivo': data.observacion})
        return info(a)

@router.post('/{alquiler_id}/multas')
def registrar_multa(alquiler_id: int, data: Cargo, admin: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        if a.get('estado') == 'cancelado':
            raise HTTPException(409, 'No se registran multas en alquileres cancelados')
        multas = a.setdefault('multas', [])
        multas.append({'id': max([int(m.get('id', 0)) for m in multas], default=0) + 1,
                       'monto': round(data.monto, 2), 'motivo': data.motivo, 'pagada': False,
                       'anulada': False, 'fecha': ahora_legible()})
        guardar_registros('alquileres', alquileres)
        bitacora(alquiler_id, 'multa_manual', admin, {'monto': data.monto, 'motivo': data.motivo})
        return info(a)

@router.post('/{alquiler_id}/multas/{multa_id}/pagar')
def registrar_pago_multa(alquiler_id: int, multa_id: int, actor: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        multa = next((m for m in a.get('multas', []) if int(m.get('id',0)) == multa_id), None)
        if not multa or multa.get('anulada') or multa.get('pagada'):
            raise HTTPException(409, 'Multa inexistente, anulada o ya pagada')
        multa['pagada'], multa['fecha_pago'] = True, ahora_legible()
        guardar_registros('alquileres', alquileres)
        bitacora(alquiler_id, 'pago_multa_registrado', actor, {'multa_id': multa_id})
        return info(a)

@router.post('/{alquiler_id}/multas/{multa_id}/anular')
def anular_multa(alquiler_id: int, multa_id: int, admin: dict = Depends(solamente_admin)):
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        multa = next((m for m in a.get('multas', []) if int(m.get('id',0)) == multa_id), None)
        if not multa or multa.get('anulada') or multa.get('pagada'):
            raise HTTPException(409, 'Solo se anulan multas pendientes')
        multa['anulada'] = True
        guardar_registros('alquileres', alquileres)
        bitacora(alquiler_id, 'multa_anulada', admin, {'multa_id': multa_id})
        return info(a)

@router.get('/{alquiler_id}/historial', dependencies=[Depends(solamente_admin)])
def historial(alquiler_id: int):
    buscar(leer_registros('alquileres'), alquiler_id)
    return [e for e in leer_registros('alquiler_eventos') if int(e.get('alquiler_id', -1)) == alquiler_id]

@router.post('/{alquiler_id}/reembolsos')
def registrar_reembolso(alquiler_id: int, data: Cargo, admin: dict = Depends(solamente_admin)):
    # Reembolso contable/simulado: no genera transferencias ni devuelve dinero real.
    with _MUTEX:
        alquileres = leer_registros('alquileres')
        i, a = buscar(alquileres, alquiler_id)
        if a.get('estado') != 'devuelto' or a.get('tipo_devolucion') != 'anticipada':
            raise HTTPException(409, 'Solo se registran reembolsos para devoluciones anticipadas')
        acumulado = sum(float(r.get('monto', 0)) for r in a.get('reembolsos', []))
        if acumulado + data.monto > float(a.get('total', 0)):
            raise HTTPException(422, 'No se puede reembolsar más que el total original')
        a.setdefault('reembolsos', []).append({'monto': round(data.monto, 2), 'motivo': data.motivo,
                                               'fecha': ahora_legible(), 'simulado': True})
        guardar_registros('alquileres', alquileres)
        bitacora(alquiler_id, 'reembolso_simulado', admin, {'monto': data.monto, 'motivo': data.motivo})
        return info(a)
