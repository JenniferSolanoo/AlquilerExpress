# AlquilerExpress | gestion_empleados
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Operaciones administrativas de cuentas de empleados.

"""Gestión de cuentas de empleados, solo administrador autenticado."""
from __future__ import annotations
from fastapi import APIRouter, Depends, HTTPException
from pydantic import BaseModel, EmailStr, Field
from app.database.database import leer_registros, guardar_registros, siguiente_id
from app.models.usuario import Usuario
from app.seguridad_roles import solamente_admin

router = APIRouter(prefix='/gestion-empleados', tags=['Empleados'], dependencies=[Depends(solamente_admin)])

class CrearEmpleado(BaseModel):
    nombre: str = Field(min_length=2, max_length=80)
    correo: EmailStr
    password: str = Field(min_length=12, max_length=128)

class EditarEmpleado(BaseModel):
    nombre: str | None = Field(default=None, min_length=2, max_length=80)
    correo: EmailStr | None = None
    password: str | None = Field(default=None, min_length=12, max_length=128)
    activo: bool | None = None


def privado(u: dict) -> dict:
    return {k: v for k, v in u.items() if k != 'password'}

@router.get('/')
def listar():
    return [privado(u) for u in leer_registros('usuarios') if u.get('rol') == 'empleado']

@router.post('/', status_code=201)
def crear(data: CrearEmpleado):
    usuarios = leer_registros('usuarios')
    email = str(data.correo).strip().lower()
    if any(str(u.get('correo','')).lower() == email for u in usuarios) or any(str(c.get('correo','')).lower() == email for c in leer_registros('clientes')):
        raise HTTPException(409, 'El correo ya está registrado')
    usuario = Usuario(siguiente_id(usuarios), data.nombre.strip(), email, Usuario.crear_hash(data.password), 'empleado', True).to_dict(incluir_password=True)
    usuarios.append(usuario)
    guardar_registros('usuarios', usuarios)
    return privado(usuario)

@router.patch('/{usuario_id}')
def modificar(usuario_id: int, data: EditarEmpleado):
    usuarios = leer_registros('usuarios')
    for i, u in enumerate(usuarios):
        if int(u['id']) != usuario_id or u.get('rol') != 'empleado':
            continue
        cambios = data.model_dump(exclude_unset=True, exclude_none=True)
        if 'correo' in cambios:
            cambios['correo'] = str(cambios['correo']).strip().lower()
            if any(int(o['id']) != usuario_id and str(o.get('correo','')).lower() == cambios['correo'] for o in usuarios) or any(str(c.get('correo','')).lower() == cambios['correo'] for c in leer_registros('clientes')):
                raise HTTPException(409, 'Correo ya registrado')
        if 'password' in cambios:
            cambios['password'] = Usuario.crear_hash(cambios['password'])
        usuarios[i] = {**u, **cambios, 'rol': 'empleado'}
        guardar_registros('usuarios', usuarios)
        return privado(usuarios[i])
    raise HTTPException(404, 'Empleado no encontrado')
