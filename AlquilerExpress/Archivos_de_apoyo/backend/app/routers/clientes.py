
import re
from fastapi import APIRouter, HTTPException, Depends
from app.database.database import guardar_registros, leer_registros, siguiente_id
from app.models.cliente import Cliente
from app.models.usuario import Usuario
from app.seguridad_gestion import exigir_gestion
from app.schemas.alquilerexpress_schema import ClienteCreate, ClienteUpdate
import base64
from pathlib import Path
from pydantic import BaseModel
router = APIRouter(prefix="/clientes", tags=["Clientes"])

#FOTO DE PERFIL
class FotoPerfilRequest(BaseModel):
    imagen_base64: str

# NORMALIZAR DATOS PARA DETECTAR DUPLICADOS

def normalizar_texto(valor):
    return str(valor or "").strip().casefold()


def normalizar_documento(valor):
    return re.sub(r"[\s-]", "", str(valor or "")).upper()


# VERIFICAR QUE LOS DATOS NO PERTENEZCAN A OTRO CLIENTE

def verificar_duplicados(
    clientes, correo, dni, licencia, pasaporte, pais,
    excluir_id=None
):
    correo = normalizar_texto(correo)
    dni = normalizar_documento(dni)
    licencia = normalizar_documento(licencia)
    pasaporte = normalizar_documento(pasaporte)
    pais = normalizar_texto(pais)

    for cliente in clientes:

        # Al editar, no comparar contra la misma cuenta
        if excluir_id is not None and cliente.get("id") == excluir_id:
            continue

        if correo and normalizar_texto(cliente.get("correo")) == correo:
            raise HTTPException(
                status_code=400,
                detail="Ya existe un cliente con ese correo electrónico"
            )

        if dni and normalizar_documento(cliente.get("dni")) == dni:
            raise HTTPException(
                status_code=400,
                detail="Ya existe un cliente con ese número de identidad"
            )

        if licencia and normalizar_documento(cliente.get("licencia")) == licencia:
            raise HTTPException(
                status_code=400,
                detail="Ya existe un cliente con ese número de licencia"
            )

        if pasaporte:
            mismo_pasaporte = (
                normalizar_documento(cliente.get("pasaporte")) == pasaporte
            )
            mismo_pais = (
                normalizar_texto(cliente.get("pais")) == pais
            )

            if mismo_pasaporte and mismo_pais:
                raise HTTPException(
                    status_code=400,
                    detail="Ya existe un cliente con ese pasaporte y país de emisión"
                )


# LISTAR CLIENTES

@router.get("/conteo")
def contar_clientes():
    return {"total": len(leer_registros("clientes"))}


@router.get("/", dependencies=[Depends(exigir_gestion)])
def listar_clientes():
    clientes = leer_registros("clientes")
    return [
        {k: v for k, v in c.items() if k != "password"}
        for c in clientes
    ]


# OBTENER CLIENTE

@router.get("/{cliente_id}", dependencies=[Depends(exigir_gestion)])
def obtener_cliente(cliente_id: int):
    clientes = leer_registros("clientes")

    for c in clientes:
        if c["id"] == cliente_id:
            return {
                k: v for k, v in c.items()
                if k != "password"
            }

    raise HTTPException(
        status_code=404,
        detail="Cliente no encontrado"
    )


# CREAR CLIENTE

@router.post("/", status_code=201)
def crear_cliente(data: ClienteCreate):

    if not data.aceptarTerminos:
        raise HTTPException(
            status_code=400,
            detail="Debe aceptar los términos y condiciones"
        )

    dni = normalizar_documento(data.dni)
    pasaporte = (data.pasaporte or "").strip()
    pais = (data.pais or "").strip()

    if data.nacionalidad == "hondurena":

        if not re.fullmatch(r"[0-9]{13}", dni):
            raise HTTPException(
                status_code=400,
                detail="El DNI debe contener exactamente 13 dígitos"
            )

    elif data.nacionalidad == "extranjera":

        if not pasaporte:
            raise HTTPException(
                status_code=400,
                detail="Ingrese su número de pasaporte"
            )

        if not pais:
            raise HTTPException(
                status_code=400,
                detail="Seleccione el país de emisión"
            )

    clientes = leer_registros("clientes")
    
     

    # Impedir registros duplicados
    verificar_duplicados(
        clientes=clientes,
        correo=data.correo,
        dni=dni,
        licencia=data.licencia,
        pasaporte=pasaporte,
        pais=pais
    )

    clave_final = Usuario.crear_hash(data.contrasena or data.password or "12345678")

    try:
        obj = Cliente(
            id=siguiente_id(clientes),
            nombre=data.nombre,
            correo=data.correo.strip(),
            telefono=data.telefono,
            licencia=data.licencia.strip(),
            password=clave_final,
            activo=True,
            apellido=data.apellido,
            sexo=data.sexo,
            nacionalidad=data.nacionalidad,
            dni=dni or None,
            pasaporte=pasaporte or None,
            pais=pais,
        )

    except ValueError as exc:
        raise HTTPException(
            status_code=400,
            detail=str(exc)
        )

    registro = obj.to_dict(incluir_password=True)

    clientes.append(registro)
    guardar_registros("clientes", clientes)

    return obj.to_dict(incluir_password=False)


# ACTUALIZAR CLIENTE

@router.put("/{cliente_id}")
def actualizar_cliente(cliente_id: int, data: ClienteUpdate):

    clientes = leer_registros("clientes")

    for idx, c in enumerate(clientes):

        if c["id"] == cliente_id:

            if not data.contrasena_actual or not Usuario.comprobar_clave(
                data.contrasena_actual, str(c.get('password', ''))
            ):
                raise HTTPException(status_code=401, detail='Ingresá tu contraseña actual para actualizar el perfil')
            if data.activo is not None:
                raise HTTPException(status_code=403, detail='No podés cambiar tu estado desde el perfil')

            nuevo_correo = (
                data.correo if data.correo is not None
                else c["correo"]
            )

            nueva_licencia = (
                data.licencia if data.licencia is not None
                else c.get("licencia", "")
            )

            nuevo_dni = (
                data.dni if data.dni is not None
                else c.get("dni")
            )

            nuevo_pasaporte = (
                data.pasaporte if data.pasaporte is not None
                else c.get("pasaporte")
            )

            nuevo_pais = (
                data.pais if data.pais is not None
                else c.get("pais", "Honduras")
            )

            # Comprobar duplicados ignorando la cuenta actual
            verificar_duplicados(
                clientes=clientes,
                correo=nuevo_correo,
                dni=nuevo_dni,
                licencia=nueva_licencia,
                pasaporte=nuevo_pasaporte,
                pais=nuevo_pais,
                excluir_id=cliente_id
            )

            try:
                obj = Cliente(
                    id=c["id"],
                    nombre=data.nombre if data.nombre is not None else c["nombre"],
                    correo=nuevo_correo,
                    telefono=data.telefono if data.telefono is not None else c.get("telefono", ""),
                    licencia=nueva_licencia,
                    password=c.get("password", "12345678"),
                    activo=data.activo if data.activo is not None else c.get("activo", True),
                    apellido=data.apellido if data.apellido is not None else c.get("apellido", ""),
                    sexo=data.sexo if data.sexo is not None else c.get("sexo", "no_indica"),
                    nacionalidad=data.nacionalidad if data.nacionalidad is not None else c.get("nacionalidad", "hondurena"),
                    dni=normalizar_documento(nuevo_dni) or None,
                    pasaporte=nuevo_pasaporte,
                    pais=nuevo_pais,
                )

            except ValueError as exc:
                raise HTTPException(
                    status_code=400,
                    detail=str(exc)
                )

            registro_actualizado = obj.to_dict(incluir_password=True)
            # Conservar identificadores y datos adicionales de la cuenta ya registrados.
            # De otro modo se invalidan enlaces pendientes al editar el perfil.
            for campo in ("foto_cuenta_uid", "foto_perfil"):
                if campo in c:
                    registro_actualizado[campo] = c[campo]
            clientes[idx] = registro_actualizado

            guardar_registros("clientes", clientes)

            return obj.to_dict(incluir_password=False)

    raise HTTPException(
        status_code=404,
        detail="Cliente no encontrado"
    )


# ELIMINAR CLIENTE

@router.delete("/{cliente_id}", dependencies=[Depends(exigir_gestion)])
def eliminar_cliente(cliente_id: int):

    clientes = leer_registros("clientes")

    nuevos = [
        c for c in clientes
        if c["id"] != cliente_id
    ]

    if len(nuevos) == len(clientes):
        raise HTTPException(
            status_code=404,
            detail="Cliente no encontrado"
        )

    if any(int(a.get('cliente_id', -1)) == cliente_id for a in leer_registros('alquileres')):
        raise HTTPException(409, 'Este cliente tiene alquileres; desactivalo para conservar su historial')

    guardar_registros("clientes", nuevos)

    return {"mensaje": "Cliente eliminado"}

#ACTUALIZAR FOTO DE PERFIL

@router.put("/{cliente_id}/foto")
def actualizar_foto_cliente(cliente_id: int, data: FotoPerfilUpdate):
    clientes = leer_registros("clientes")
    for idx, c in enumerate(clientes):
        if int(c.get("id", -1)) == cliente_id:
            actualizado = dict(c)
            actualizado["foto_perfil"] = data.foto_perfil
            clientes[idx] = actualizado
            guardar_registros("clientes", clientes)
            return {k: v for k, v in actualizado.items() if k != "password"}
    raise HTTPException(status_code=404, detail="Cliente no encontrado")
