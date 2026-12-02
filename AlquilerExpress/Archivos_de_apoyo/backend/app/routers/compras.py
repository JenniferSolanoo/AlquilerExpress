# AlquilerExpress | compras
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Registro de compras y actualización del inventario.

from datetime import datetime
from fastapi import APIRouter, HTTPException
from app.database.database import leer_registros, guardar_registros, siguiente_id
from app.schemas.alquilerexpress_schema import CompraCreate, VehiculoCreate
from app.routers.vehiculos import crear_vehiculo

router = APIRouter(prefix="/compras", tags=["Compras / Inventario"])


@router.get("/")
def listar_compras():
    return leer_registros("compras")


@router.post("/", status_code=201)
def registrar_compra(data: CompraCreate):
    """Una compra registra un automóvil nuevo, nunca suma unidades a una placa."""
    if data.costo_unitario < 0:
        raise HTTPException(status_code=400, detail="El costo no puede ser negativo")
    datos_vehiculo = VehiculoCreate.model_validate(
        data.model_dump(exclude={"costo_unitario", "proveedor"})
    )
    vehiculo = crear_vehiculo(datos_vehiculo)
    compras = leer_registros("compras")
    compra = {
        "id": siguiente_id(compras),
        "vehiculo_id": vehiculo["id"],
        "placa": vehiculo["placa"],
        "costo_unitario": data.costo_unitario,
        "total_compra": data.costo_unitario,
        "proveedor": data.proveedor,
        "fecha": datetime.now().isoformat(),
    }
    compras.append(compra)
    guardar_registros("compras", compras)
    return {"compra": compra, "vehiculo": vehiculo}
