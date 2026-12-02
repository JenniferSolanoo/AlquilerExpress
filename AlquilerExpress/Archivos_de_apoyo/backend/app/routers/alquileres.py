# AlquilerExpress | alquileres
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Endpoints para consultar y registrar alquileres.

from datetime import datetime
from fastapi import APIRouter, HTTPException, Depends
from app.seguridad_operaciones import solamente_admin
from app.database.database import leer_registros, guardar_registros, siguiente_id
from app.functional.operaciones import calcular_totales_factura
from app.schemas.alquilerexpress_schema import AlquilerCreate

router = APIRouter(prefix="/alquileres", tags=["Alquileres"])


@router.get("/", dependencies=[Depends(solamente_admin)])
def listar_alquileres():
    return leer_registros("alquileres")


@router.post("/", status_code=201)
def crear_alquiler(data: AlquilerCreate):
    clientes = leer_registros("clientes")
    cliente = next((c for c in clientes if c["id"] == data.cliente_id), None)
    if not cliente:
        raise HTTPException(status_code=404, detail="Cliente no encontrado")

    vehiculos = leer_registros("vehiculos")
    v_idx = next((i for i, v in enumerate(vehiculos) if v["id"] == data.vehiculo_id), None)
    if v_idx is None:
        raise HTTPException(status_code=404, detail="Vehículo no encontrado")

    vehiculo = vehiculos[v_idx]
    if not vehiculo.get("disponible", False) or vehiculo.get("estado") in ("alquilado", "fuera_servicio") or any(
        a.get("vehiculo_id") == data.vehiculo_id and a.get("estado") in ("activo", "confirmado", "en_curso", "atrasado")
        for a in leer_registros("alquileres")
    ):
        raise HTTPException(status_code=400, detail="El vehículo no está disponible para alquiler")

    # El portal de clientes envía fecha y hora; el panel interno usa fechas sin hora.
    try:
        desde = datetime.fromisoformat(data.fecha_inicio.replace('Z', '+00:00'))
        hasta = datetime.fromisoformat(data.fecha_fin.replace('Z', '+00:00'))
    except ValueError:
        raise HTTPException(status_code=422, detail='Formato de fecha inválido')
    if hasta <= desde or max(1, (hasta.date() - desde.date()).days) != data.dias:
        raise HTTPException(status_code=422, detail='Los días deben coincidir con las fechas')
    if data.dias <= 0:
        raise HTTPException(status_code=400, detail="Los días de alquiler deben ser mayores que cero")

    # La placa identifica un vehículo físico: no se disminuye inventario.
    vehiculos[v_idx].pop("stock", None)
    vehiculos[v_idx]["estado"] = "alquilado"
    vehiculos[v_idx]["disponible"] = False
    guardar_registros("vehiculos", vehiculos)

    calculo = calcular_totales_factura(
        detalles=[
            {
                "concepto": f"Alquiler {vehiculo['marca']} {vehiculo['modelo']} ({data.dias} días)",
                "cantidad": data.dias,
                "precio_unitario": vehiculo["precio_dia"],
            }
        ],
        tasa_impuesto=data.tasa_impuesto,
    )

    alquileres = leer_registros("alquileres")
    alquiler_id = siguiente_id(alquileres)
    alquiler = {
        "id": alquiler_id,
        "cliente_id": data.cliente_id,
        "vehiculo_id": data.vehiculo_id,
        "dias": data.dias,
        "fecha_inicio": data.fecha_inicio,
        "fecha_fin": data.fecha_fin,
        "estado": "confirmado",
        "precio_dia": float(vehiculo["precio_dia"]),
        "total": calculo["total"],
    }
    alquileres.append(alquiler)
    guardar_registros("alquileres", alquileres)

    # Genera factura asociada automáticamente
    facturas = leer_registros("facturas")
    factura_id = siguiente_id(facturas)
    factura = {
        "id": factura_id,
        "numero": f"FAC-{factura_id:05d}",
        "fecha": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "alquiler_id": alquiler_id,
        "cliente": {
            "id": cliente["id"],
            "nombre": cliente["nombre"],
            "correo": cliente["correo"],
        },
        "detalle": calculo["detalles"],
        "subtotal": calculo["subtotal"],
        "impuesto": calculo["impuesto"],
        "total": calculo["total"],
        "estado_pago": "pendiente",
    }
    facturas.append(factura)
    guardar_registros("facturas", facturas)

    return {"alquiler": alquiler, "factura": factura}


@router.put("/{alquiler_id}/devolver", dependencies=[Depends(solamente_admin)])
def devolver_vehiculo(alquiler_id: int):
    raise HTTPException(status_code=410, detail="Usá el gestor de alquileres para registrar la devolución y su historial")
