# AlquilerExpress | vehiculos
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Inventario de vehículos y consulta de disponibilidad.

from fastapi import APIRouter, HTTPException
from fastapi.responses import FileResponse
from pathlib import Path
import re
from app.database.database import leer_registros, guardar_registros, siguiente_id
from app.functional.operaciones import filtrar_vehiculos
from app.models.vehiculo import Vehiculo
from app.schemas.alquilerexpress_schema import VehiculoCreate, VehiculoUpdate, CalculadoraCostoRequest

router = APIRouter(prefix="/vehiculos", tags=["Vehículos"])


def _placa_clave(placa: str) -> str:
    """Ignora guiones y espacios al comparar placas."""
    return re.sub(r"[-\s]", "", str(placa).upper())


def _comprobar_placa(vehiculos: list[dict], placa: str, excluir_id: int | None = None) -> None:
    placa = _placa_clave(placa)
    if not placa:
        raise HTTPException(status_code=400, detail="La placa es obligatoria")
    if any(_placa_clave(v.get("placa", "")) == placa and v.get("id") != excluir_id
           for v in vehiculos):
        raise HTTPException(status_code=409, detail="Ya hay un vehículo registrado con esa placa")


# Obtiene los vehículos asociados a alquileres que siguen activos.
def _alquilados_activos() -> set[int]:
    return {int(a["vehiculo_id"]) for a in leer_registros("alquileres")
            if a.get("estado") == "activo" and a.get("vehiculo_id") is not None}


def _como_objeto(v: dict) -> Vehiculo:
    return Vehiculo(
        id=v["id"], marca=v["marca"], modelo=v["modelo"], anio=v["anio"],
        categoria=v["categoria"], precio_dia=v["precio_dia"],
        disponible=v.get("disponible", True),
        placa=v.get("placa", ""),
        estado=v.get("estado"),
        ubicacion=v.get("ubicacion", "Tegucigalpa"), imagen=v.get("imagen", ""),
        capacidad_personas=v.get("capacidad_personas") or 5,
        descripcion=v.get("descripcion") or "",
    )


@router.get("/")
def listar_vehiculos(disponibles: bool = False, marca: str | None = None,
                     anio: int | None = None, categoria: str | None = None):
    alquilados = _alquilados_activos()
    vehiculos = []
    for v in leer_registros("vehiculos"):
        normalizado = {**v}
        if int(v["id"]) in alquilados:
            normalizado["estado"] = "alquilado"
            normalizado["disponible"] = False
        vehiculos.append(_como_objeto(normalizado).to_dict())
    return filtrar_vehiculos(
        vehiculos=vehiculos, solo_disponibles=disponibles,
        marca=marca, anio=anio, categoria=categoria,
    )


@router.post("/calcular-costo")
def calcular_costo(payload: CalculadoraCostoRequest):
    v = next((v for v in leer_registros("vehiculos") if v["id"] == payload.vehiculo_id), None)
    if not v:
        raise HTTPException(status_code=404, detail="Vehículo no encontrado")
    try:
        subtotal = _como_objeto(v).calcular_costo_alquiler(payload.dias)
    except ValueError as exc:
        raise HTTPException(status_code=400, detail=str(exc))
    impuesto = round(subtotal * payload.tasa_impuesto, 2)
    return {
        "vehiculo_id": v["id"], "vehiculo": f"{v['marca']} {v['modelo']} ({v['anio']})",
        "disponible": v.get("disponible", False), "dias": payload.dias,
        "precio_dia": v["precio_dia"], "subtotal": subtotal,
        "impuesto": impuesto, "total": round(subtotal + impuesto, 2),
    }


@router.post("/", status_code=201)
def crear_vehiculo(data: VehiculoCreate):
    vehiculos = leer_registros("vehiculos")
    _comprobar_placa(vehiculos, data.placa)
    datos = data.model_dump()
    if "estado" not in data.model_fields_set and "disponible" in data.model_fields_set:
        datos["estado"] = "disponible" if data.disponible else "fuera_servicio"
    if datos["estado"] not in {"disponible", "fuera_servicio"}:
        raise HTTPException(status_code=400, detail="Un vehículo nuevo no puede registrarse como alquilado")
    try:
        registro = _como_objeto({"id": siguiente_id(vehiculos), **datos}).to_dict()
    except ValueError as exc:
        raise HTTPException(status_code=400, detail=str(exc))
    vehiculos.append(registro)
    guardar_registros("vehiculos", vehiculos)
    return registro


@router.put("/{vehiculo_id}")
def actualizar_vehiculo(vehiculo_id: int, data: VehiculoUpdate):
    vehiculos = leer_registros("vehiculos")
    for idx, original in enumerate(vehiculos):
        if original["id"] == vehiculo_id:
            cambios = data.model_dump(exclude_unset=True, exclude_none=True)
            placa = cambios.get("placa", original.get("placa", ""))
            _comprobar_placa(vehiculos, placa, excluir_id=vehiculo_id)
            alquilado = vehiculo_id in _alquilados_activos()
            actual_estado = original.get("estado") or ("disponible" if original.get("disponible", False) else "fuera_servicio")
            if alquilado and ("estado" in cambios and cambios["estado"] != "alquilado"):
                raise HTTPException(status_code=409, detail="No se puede cambiar el estado de un vehículo con un alquiler activo")
            if not alquilado and cambios.get("estado") == "alquilado":
                raise HTTPException(status_code=400, detail="El estado Alquilado lo asigna el sistema al registrar el alquiler")
            nuevo = {**original, **cambios}
            nuevo.pop("stock", None)
            if "estado" not in cambios and "disponible" in cambios:
                nuevo["estado"] = "disponible" if cambios["disponible"] else "fuera_servicio"
            else:
                nuevo["estado"] = "alquilado" if alquilado else cambios.get("estado", actual_estado)
            nuevo.setdefault("ubicacion", "Tegucigalpa")
            nuevo.setdefault("imagen", "")
            try:
                vehiculos[idx] = _como_objeto(nuevo).to_dict()
            except ValueError as exc:
                raise HTTPException(status_code=400, detail=str(exc))
            guardar_registros("vehiculos", vehiculos)
            return vehiculos[idx]
    raise HTTPException(status_code=404, detail="Vehículo no encontrado")


@router.get("/fotos/{nombre}", include_in_schema=False)
def fotografia_vehiculo(nombre: str):
    """Sirve imágenes públicas del catálogo, guardadas por el portal PHP."""
    if re.fullmatch(r"[a-f0-9]{32}\.(?:jpg|png|webp)", nombre) is None:
        raise HTTPException(status_code=404, detail="Fotografía no encontrada")
    ruta = Path(__file__).resolve().parents[1] / "media" / "vehiculos" / nombre
    if not ruta.is_file():
        raise HTTPException(status_code=404, detail="Fotografía no encontrada")
    tipo = {"jpg": "image/jpeg", "png": "image/png", "webp": "image/webp"}[nombre.rsplit(".", 1)[1]]
    return FileResponse(ruta, media_type=tipo, headers={
        "X-Content-Type-Options": "nosniff", "Cache-Control": "public, max-age=86400"
    })


@router.delete("/{vehiculo_id}")
def eliminar_vehiculo(vehiculo_id: int):
    vehiculos = leer_registros("vehiculos")
    if not any(v["id"] == vehiculo_id for v in vehiculos):
        raise HTTPException(status_code=404, detail="Vehículo no encontrado")
    if any(a.get("vehiculo_id") == vehiculo_id for a in leer_registros("alquileres")):
        raise HTTPException(status_code=409, detail="Este vehículo tiene alquileres registrados. Marcálo como no disponible para conservar el historial.")
    if any(c.get("vehiculo_id") == vehiculo_id for c in leer_registros("compras")):
        raise HTTPException(status_code=409, detail="Este vehículo tiene compras registradas. Marcálo como no disponible para conservar el inventario histórico.")
    guardar_registros("vehiculos", [v for v in vehiculos if v["id"] != vehiculo_id])
    return {"mensaje": "Vehículo eliminado"}
