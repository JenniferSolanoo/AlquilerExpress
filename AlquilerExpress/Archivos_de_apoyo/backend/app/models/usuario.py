from fastapi import APIRouter, HTTPException, Depends
from app.database.database import guardar_registros, leer_registros, siguiente_id
from app.models.usuario import Usuario
from app.seguridad_gestion import exigir_gestion
from app.schemas.alquilerexpress_schema import (
    FotoPerfilUpdate,
    UsuarioCreate,
    UsuarioUpdate,
    UsuarioPerfilUpdate,
)

router = APIRouter(prefix="/usuarios", tags=["Usuarios"])


@router.get("/", dependencies=[Depends(exigir_gestion)])
def listar_usuarios():
    usuarios = leer_registros("usuarios")
    return [
        {k: v for k, v in u.items() if k != "password"}
        for u in usuarios
    ]


@router.get("/{usuario_id}", dependencies=[Depends(exigir_gestion)])
def obtener_usuario(usuario_id: int):
    usuarios = leer_registros("usuarios")
    for u in usuarios:
        if u["id"] == usuario_id:
            return {k: v for k, v in u.items() if k != "password"}
    raise HTTPException(status_code=404, detail="Usuario no encontrado")


@router.post("/", status_code=201, dependencies=[Depends(exigir_gestion)])
def crear_usuario(data: UsuarioCreate):
    usuarios = leer_registros("usuarios")
    if any(u.get("correo") == data.correo for u in usuarios):
        raise HTTPException(status_code=400, detail="Ya existe un usuario con ese correo")

    try:
        obj = Usuario(
            id=siguiente_id(usuarios),
            nombre=data.nombre,
            correo=data.correo,
            password=Usuario.crear_hash(data.password),
            rol=data.rol,
            activo=True,
            foto_perfil=data.foto_perfil,
        )
    except ValueError as exc:
        raise HTTPException(status_code=400, detail=str(exc))

    registro = obj.to_dict(incluir_password=True)
    usuarios.append(registro)
    guardar_registros("usuarios", usuarios)
    return obj.to_dict(incluir_password=False)


@router.put("/{usuario_id}/perfil")
def actualizar_perfil_administrador(usuario_id: int, data: UsuarioPerfilUpdate):
    """Cambiar datos personales y clave comprobando la contraseña existente.

    Esta operación no permite modificar el rol ni el estado del usuario.
    Nota: los endpoints antiguos de /usuarios/ aún requieren una reforma
    de autenticación/autorización antes de usar el sistema en producción.
    """
    usuarios = leer_registros("usuarios")
    for idx, u in enumerate(usuarios):
        if u.get("id") != usuario_id:
            continue
        if u.get("rol") != "admin" or not u.get("activo", True):
            raise HTTPException(status_code=403, detail="Cuenta administrativa no disponible")
        if not data.contrasena_actual or not Usuario.comprobar_clave(
            data.contrasena_actual, str(u.get("password", ""))
        ):
            raise HTTPException(status_code=401, detail="La contraseña actual no es correcta")

        if (
            data.nombre is None
            and data.correo is None
            and data.contrasena_nueva is None
            and data.foto_perfil is None
        ):
            raise HTTPException(status_code=400, detail="No se enviaron cambios")

        actualizado = dict(u)
        if data.nombre is not None:
            nombre = data.nombre.strip()
            if len(nombre) < 2 or len(nombre) > 80:
                raise HTTPException(status_code=400, detail="El nombre debe tener entre 2 y 80 caracteres")
            actualizado["nombre"] = nombre
        if data.correo is not None:
            correo = str(data.correo).strip().lower()
            if any(
                otro.get("id") != usuario_id and str(otro.get("correo", "")).lower() == correo
                for otro in usuarios
            ):
                raise HTTPException(status_code=409, detail="El correo ya pertenece a otro administrador")
            actualizado["correo"] = correo
        if data.contrasena_nueva is not None:
            nueva = data.contrasena_nueva
            if len(nueva) < 12 or len(nueva) > 128:
                raise HTTPException(status_code=400, detail="La contraseña nueva debe tener entre 12 y 128 caracteres")
            if Usuario.comprobar_clave(nueva, str(u.get("password", ""))):
                raise HTTPException(status_code=400, detail="La contraseña nueva debe ser diferente")
            actualizado["password"] = Usuario.crear_hash(nueva)
        if data.foto_perfil is not None:
            actualizado["foto_perfil"] = data.foto_perfil

        usuarios[idx] = actualizado
        guardar_registros("usuarios", usuarios)
        return {k: v for k, v in actualizado.items() if k != "password"}

    raise HTTPException(status_code=404, detail="Administrador no encontrado")


@router.put("/{usuario_id}/foto")
def actualizar_foto_usuario(usuario_id: int, data: FotoPerfilUpdate):
    usuarios = leer_registros("usuarios")
    for idx, u in enumerate(usuarios):
        if int(u.get("id", -1)) == usuario_id:
            actualizado = dict(u)
            actualizado["foto_perfil"] = data.foto_perfil
            usuarios[idx] = actualizado
            guardar_registros("usuarios", usuarios)
            return {k: v for k, v in actualizado.items() if k != "password"}
    raise HTTPException(status_code=404, detail="Usuario no encontrado")


@router.put("/{usuario_id}", dependencies=[Depends(exigir_gestion)])
def actualizar_usuario(usuario_id: int, data: UsuarioUpdate):
    usuarios = leer_registros("usuarios")
    for idx, u in enumerate(usuarios):
        if u["id"] == usuario_id:
            activo = data.activo if data.activo is not None else u.get("activo", True)
            foto = data.foto_perfil if data.foto_perfil is not None else u.get("foto_perfil")
            try:
                obj = Usuario(
                    id=u["id"],
                    nombre=data.nombre if data.nombre is not None else u["nombre"],
                    correo=data.correo if data.correo is not None else u["correo"],
                    password=Usuario.crear_hash(data.password) if data.password is not None else u.get("password", ""),
                    rol=data.rol if data.rol is not None else u.get("rol", "admin"),
                    activo=activo,
                    foto_perfil=foto,
                )
            except ValueError as exc:
                raise HTTPException(status_code=400, detail=str(exc))

            usuarios[idx] = obj.to_dict(incluir_password=True)
            guardar_registros("usuarios", usuarios)
            return obj.to_dict(incluir_password=False)

    raise HTTPException(status_code=404, detail="Usuario no encontrado")


@router.delete("/{usuario_id}", dependencies=[Depends(exigir_gestion)])
def eliminar_usuario(usuario_id: int):
    usuarios = leer_registros("usuarios")
    nuevos = [u for u in usuarios if u["id"] != usuario_id]
    if len(nuevos) == len(usuarios):
        raise HTTPException(status_code=404, detail="Usuario no encontrado")
    guardar_registros("usuarios", nuevos)
    return {"mensaje": "Usuario eliminado"}