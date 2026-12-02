# AlquilerExpress | facturas
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Consulta de las facturas generadas por los alquileres.

"""Consulta de facturas emitidas. Los documentos no se eliminan del historial."""
from fastapi import APIRouter, Depends, HTTPException
from app.database.database import leer_registros
from app.seguridad_operaciones import solamente_admin

router = APIRouter(prefix='/facturas', tags=['Facturas'])


@router.get('/', dependencies=[Depends(solamente_admin)])
def listar_facturas():
    return leer_registros('facturas')


@router.get('/{factura_id}', dependencies=[Depends(solamente_admin)])
def obtener_factura(factura_id: int):
    factura = next((f for f in leer_registros('facturas') if int(f.get('id', -1)) == factura_id), None)
    if factura is None:
        raise HTTPException(404, 'Factura no encontrada')
    return factura


@router.delete('/{factura_id}', dependencies=[Depends(solamente_admin)])
def eliminar_factura(factura_id: int):
    raise HTTPException(409, 'Las facturas no se eliminan porque forman parte del historial de operaciones')
