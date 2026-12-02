# AlquilerExpress | gestion_usuarios
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Gestión de cuentas mediante autorización administrativa.

"""CRUD administrativo para admins y clientes, protegido por clave independiente."""
from __future__ import annotations

from fastapi import APIRouter, Depends, HTTPException, Request
from pydantic import BaseModel, Field, EmailStr

from app.database.database import guardar_registros, leer_registros, siguiente_id
from app.models.usuario import Usuario
from app.schemas.alquilerexpress_schema import ClienteCreate, ClienteUpdate, UsuarioCreate, UsuarioUpdate
from app.routers import clientes as modulo_clientes
from app.seguridad_gestion import SolicitudClave, desbloquear, exigir_gestion

router = APIRouter(prefix='/gestion-usuarios', tags=['Gestión de usuarios'])


def publico(registro: dict) -> dict:
    return {k: v for k, v in registro.items() if k != 'password'}


def buscar(registros: list[dict], identificador: int) -> tuple[int, dict]:
    for indice, registro in enumerate(registros):
        if int(registro.get('id', -1)) == identificador:
            return indice, registro
    raise HTTPException(404, 'Registro no encontrado')


@router.post('/desbloquear')
def habilitar(body: SolicitudClave, request: Request):
    return desbloquear(body.clave, request)


@router.get('/administradores', dependencies=[Depends(exigir_gestion)])
def listar_administradores():
    return [publico(u) for u in leer_registros('usuarios') if u.get('rol') == 'admin']


@router.post('/administradores', status_code=201, dependencies=[Depends(exigir_gestion)])
def crear_administrador(datos: UsuarioCreate):
    usuarios = leer_registros('usuarios')
    correo = str(datos.correo).strip().lower()
    if len(datos.password) < 12:
        raise HTTPException(400, 'La contraseña debe tener al menos 12 caracteres')
    if any(u.get('correo', '').lower() == correo for u in usuarios):
        raise HTTPException(409, 'El correo ya está registrado')
    try:
        objeto = Usuario(siguiente_id(usuarios), datos.nombre, correo,
                         Usuario.crear_hash(datos.password), 'admin', True)
    except ValueError as exc:
        raise HTTPException(400, str(exc))
    registro = objeto.to_dict(incluir_password=True)
    usuarios.append(registro)
    guardar_registros('usuarios', usuarios)
    return publico(registro)


@router.put('/administradores/{usuario_id}', dependencies=[Depends(exigir_gestion)])
def editar_administrador(usuario_id: int, datos: UsuarioUpdate):
    usuarios = leer_registros('usuarios')
    i, usuario = buscar(usuarios, usuario_id)
    if usuario.get('rol') != 'admin':
        raise HTTPException(404, 'Administrador no encontrado')
    cambios = datos.model_dump(exclude_unset=True, exclude_none=True)
    if 'rol' in cambios and cambios['rol'] != 'admin':
        raise HTTPException(400, 'No se permite cambiar el rol en esta sección')
    if 'correo' in cambios:
        cambios['correo'] = str(cambios['correo']).strip().lower()
        if any(u.get('id') != usuario_id and u.get('correo', '').lower() == cambios['correo'] for u in usuarios):
            raise HTTPException(409, 'El correo ya está registrado')
    if 'password' in cambios:
        if len(cambios['password']) < 12:
            raise HTTPException(400, 'La contraseña debe tener al menos 12 caracteres')
        cambios['password'] = Usuario.crear_hash(cambios['password'])
    if cambios.get('activo') is False and usuario.get('activo', True):
        if sum(u.get('rol') == 'admin' and u.get('activo', True) for u in usuarios) < 2:
            raise HTTPException(409, 'No podés desactivar al último administrador activo')
    actualizado = {**usuario, **cambios, 'rol': 'admin'}
    try:
        Usuario(int(actualizado['id']), actualizado['nombre'], actualizado['correo'],
                actualizado.get('password', ''), 'admin', actualizado.get('activo', True))
    except ValueError as exc:
        raise HTTPException(400, str(exc))
    usuarios[i] = actualizado
    guardar_registros('usuarios', usuarios)
    return publico(actualizado)


@router.delete('/administradores/{usuario_id}', dependencies=[Depends(exigir_gestion)])
def eliminar_administrador(usuario_id: int):
    usuarios = leer_registros('usuarios')
    i, usuario = buscar(usuarios, usuario_id)
    if usuario.get('rol') != 'admin':
        raise HTTPException(404, 'Administrador no encontrado')
    if usuario.get('activo', True) and sum(u.get('rol') == 'admin' and u.get('activo', True) for u in usuarios) < 2:
        raise HTTPException(409, 'No podés eliminar al último administrador activo')
    usuarios.pop(i)
    guardar_registros('usuarios', usuarios)
    return {'mensaje': 'Administrador eliminado'}


@router.get('/clientes', dependencies=[Depends(exigir_gestion)])
def listar_clientes():
    return [publico(c) for c in leer_registros('clientes')]


@router.post('/clientes', status_code=201, dependencies=[Depends(exigir_gestion)])
def crear_cliente(datos: ClienteCreate):
    # Reutiliza la misma validación del registro de clientes.
    return modulo_clientes.crear_cliente(datos)


class ActualizarClienteGestion(ClienteUpdate):
    password: str | None = Field(default=None, max_length=128)


@router.put('/clientes/{cliente_id}', dependencies=[Depends(exigir_gestion)])
def editar_cliente(cliente_id: int, datos: ActualizarClienteGestion):
    clientes = leer_registros('clientes')
    i, original = buscar(clientes, cliente_id)
    cambios = datos.model_dump(exclude_unset=True)
    cambios.pop('contrasena_actual', None)
    clave_nueva = cambios.pop('password', None)
    # Protege la unicidad de correo, documento y licencia, también al editar desde admin.
    modulo_clientes.verificar_duplicados(
        clientes,
        cambios.get('correo', original.get('correo')),
        cambios.get('dni', original.get('dni')),
        cambios.get('licencia', original.get('licencia')),
        cambios.get('pasaporte', original.get('pasaporte')),
        cambios.get('pais', original.get('pais')),
        excluir_id=cliente_id,
    )
    if clave_nueva is not None and len(clave_nueva) < 8:
        raise HTTPException(400, 'La contraseña de cliente debe tener al menos 8 caracteres')
    # Preserva campos personalizados como foto_perfil/foto_cuenta_uid.
    nuevo = {**original, **cambios}
    if nuevo.get('nacionalidad') == 'hondurena':
        import re
        dni = re.sub(r'[\s-]', '', str(nuevo.get('dni') or ''))
        if not re.fullmatch(r'[0-9]{13}', dni):
            raise HTTPException(400, 'El DNI de un cliente hondureño debe tener 13 dígitos')
        nuevo['dni'] = dni
    if nuevo.get('nacionalidad') == 'extranjera' and (not nuevo.get('pasaporte') or not nuevo.get('pais')):
        raise HTTPException(400, 'La nacionalidad extranjera requiere pasaporte y país')
    if not str(nuevo.get('nombre', '')).strip() or '@' not in str(nuevo.get('correo', '')):
        raise HTTPException(400, 'Nombre o correo inválido')
    if clave_nueva:
        nuevo['password'] = Usuario.crear_hash(clave_nueva)
    clientes[i] = nuevo
    guardar_registros('clientes', clientes)
    return publico(nuevo)


@router.delete('/clientes/{cliente_id}', dependencies=[Depends(exigir_gestion)])
def eliminar_cliente(cliente_id: int):
    clientes = leer_registros('clientes')
    i, _ = buscar(clientes, cliente_id)
    if any(int(a.get('cliente_id', -1)) == cliente_id for a in leer_registros('alquileres')):
        raise HTTPException(409, 'Este cliente tiene alquileres; desactivalo para conservar su historial')
    clientes.pop(i)
    guardar_registros('clientes', clientes)
    return {'mensaje': 'Cliente eliminado'}
