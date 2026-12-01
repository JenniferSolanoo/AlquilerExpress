from typing import Optional
from pydantic import BaseModel, EmailStr, field_validator, Field


class LoginRequest(BaseModel):
    # Acepta "usuario" (correo, nombre o dni) o "correo"
    usuario: Optional[str] = None
    correo: Optional[str] = None
    contrasena: Optional[str] = None
    password: Optional[str] = None

    def identificador(self) -> str:
        return (self.usuario or self.correo or "").strip()

    def clave(self) -> str:
        return self.contrasena if self.contrasena is not None else (self.password or "")


class SolicitarRestablecimiento(BaseModel):
    correo: EmailStr


class ConfirmarRestablecimiento(BaseModel):
    token: str = Field(min_length=40, max_length=256)
    contrasena_nueva: str = Field(min_length=8, max_length=128)


class FotoPerfilUpdate(BaseModel):
    foto_perfil: Optional[str] = None


class UsuarioCreate(BaseModel):
    nombre: str
    correo: EmailStr
    password: str
    rol: str = "admin"
    foto_perfil: Optional[str] = None


class UsuarioUpdate(BaseModel):
    nombre: Optional[str] = None
    correo: Optional[EmailStr] = None
    password: Optional[str] = None
    rol: Optional[str] = None
    activo: Optional[bool] = None
    foto_perfil: Optional[str] = None


class UsuarioPerfilUpdate(BaseModel):
    # La contraseña actual se exige para editar el propio perfil.
    contrasena_actual: str
    nombre: Optional[str] = None
    correo: Optional[EmailStr] = None
    contrasena_nueva: Optional[str] = None
    foto_perfil: Optional[str] = None


class ClienteCreate(BaseModel):
    nombre: str
    apellido: str = ""
    sexo: str = "no_indica"
    nacionalidad: str = "hondurena"
    dni: Optional[str] = None
    pasaporte: Optional[str] = None
    pais: str = "Honduras"
    licencia: str
    telefono: str
    correo: EmailStr
    contrasena: Optional[str] = None
    password: Optional[str] = None
    aceptarTerminos: bool = True
    foto_perfil: Optional[str] = None

    @field_validator("contrasena", mode="before")
    @classmethod
    def permitir_password_alternativo(cls, v, info):
        if v:
            return v
        return info.data.get("password") or "12345678"


class ClienteUpdate(BaseModel):
    contrasena_actual: Optional[str] = None  # Solo para editar el propio perfil
    nombre: Optional[str] = None
    apellido: Optional[str] = None
    sexo: Optional[str] = None
    nacionalidad: Optional[str] = None
    dni: Optional[str] = None
    pasaporte: Optional[str] = None
    pais: Optional[str] = None
    licencia: Optional[str] = None
    telefono: Optional[str] = None
    correo: Optional[EmailStr] = None
    activo: Optional[bool] = None
    foto_perfil: Optional[str] = None


class VehiculoCreate(BaseModel):
    """Cada registro representa un automóvil físico, identificado por una placa."""
    placa: str = Field(min_length=4, max_length=16)
    marca: str
    modelo: str
    anio: int
    categoria: str
    precio_dia: float
    estado: str = "disponible"
    disponible: bool = True  # Compatibilidad con el portal de clientes
    ubicacion: str = "Tegucigalpa"
    imagen: str = ""
    capacidad_personas: int = Field(default=5, ge=2, le=18)
    descripcion: str = Field(default="", max_length=240)


class VehiculoUpdate(BaseModel):
    placa: Optional[str] = None
    marca: Optional[str] = None
    modelo: Optional[str] = None
    anio: Optional[int] = None
    categoria: Optional[str] = None
    precio_dia: Optional[float] = None
    estado: Optional[str] = None
    disponible: Optional[bool] = None
    ubicacion: Optional[str] = None
    imagen: Optional[str] = None
    capacidad_personas: Optional[int] = Field(default=None, ge=2, le=18)
    descripcion: Optional[str] = Field(default=None, max_length=240)


class CalculadoraCostoRequest(BaseModel):
    vehiculo_id: int
    dias: int
    tasa_impuesto: float = 0.15


class CompraCreate(VehiculoCreate):
    """Comprar una unidad crea un vehículo nuevo con placa propia."""
    costo_unitario: float = Field(ge=0)
    proveedor: str = "Proveedor general"


class AlquilerCreate(BaseModel):
    cliente_id: int
    vehiculo_id: int
    dias: int
    fecha_inicio: str
    fecha_fin: str
    ubicacion_recogida: str = "Tegucigalpa"
    edad_conductor: str = "25-29"
    tasa_impuesto: float = 0.15


class PagoCreate(BaseModel):
    factura_id: int
    monto: float
    metodo: str = "simulado_tarjeta"