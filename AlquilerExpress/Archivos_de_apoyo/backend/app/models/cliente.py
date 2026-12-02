# AlquilerExpress | cliente
# Versión: 1.0.0.0
# Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Modelo de cliente y relación con los datos de persona y usuario.

from app.models.persona import Persona
from app.models.usuario import Usuario


class Cliente(Persona):
    def __init__(
        self,
        id: int,
        nombre: str,
        correo: str,
        telefono: str,
        licencia: str,
        password: str = "12345678",
        activo: bool = True,
        apellido: str = "",
        sexo: str = "no_indica",
        nacionalidad: str = "hondurena",
        dni: str | None = None,
        pasaporte: str | None = None,
        pais: str = "Honduras",
    ):
        super().__init__(id=id, nombre=nombre, correo=correo, activo=activo)
        self.telefono = telefono
        self.licencia = licencia
        self.apellido = apellido
        self.sexo = sexo
        self.nacionalidad = nacionalidad
        self.dni = dni
        self.pasaporte = pasaporte
        self.pais = pais
        self.__password = password

    def verificar_password(self, password_ingresada: str) -> bool:
        return Usuario.comprobar_clave(password_ingresada, self.__password)

    def to_dict(self, incluir_password: bool = False) -> dict:
        data = {
            "id": self.id,
            "nombre": self.nombre,
            "apellido": self.apellido,
            "sexo": self.sexo,
            "nacionalidad": self.nacionalidad,
            "dni": self.dni,
            "pasaporte": self.pasaporte,
            "pais": self.pais,
            "correo": self.correo,
            "telefono": self.telefono,
            "licencia": self.licencia,
            "activo": self.activo,
        }
        if incluir_password:
            data["password"] = self.__password
        return data