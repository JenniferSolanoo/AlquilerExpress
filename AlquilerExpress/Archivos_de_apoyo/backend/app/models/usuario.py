# AlquilerExpress | usuario
# Versión: 1.0.0.0
# Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Representación de usuarios y verificación de contraseñas.

import hashlib
import hmac
import secrets

from app.models.persona import Persona


class Usuario(Persona):
    def __init__(self, id: int, nombre: str, correo: str, password: str, rol: str = "admin", activo: bool = True):
        super().__init__(id=id, nombre=nombre, correo=correo, activo=activo)
        self.__password = password
        self.rol = rol

    @staticmethod
    def crear_hash(password: str) -> str:
        """Hash PBKDF2 para las nuevas claves, sin dependencias externas."""
        rondas = 310_000
        sal = secrets.token_hex(16)
        digest = hashlib.pbkdf2_hmac('sha256', password.encode('utf-8'), bytes.fromhex(sal), rondas)
        return f'pbkdf2_sha256${rondas}${sal}${digest.hex()}'

    @staticmethod
    def comprobar_clave(password_ingresada: str, valor_guardado: str) -> bool:
        """Admite hashes nuevos y contraseñas antiguas del JSON legado."""
        if valor_guardado.startswith('pbkdf2_sha256$'):
            try:
                _, iteraciones, sal, digest = valor_guardado.split('$', 3)
                rondas = int(iteraciones)
                if rondas < 100_000 or rondas > 1_000_000:
                    return False
                esperado = bytes.fromhex(digest)
                calculado = hashlib.pbkdf2_hmac('sha256', password_ingresada.encode('utf-8'), bytes.fromhex(sal), rondas)
                return hmac.compare_digest(calculado, esperado)
            except (ValueError, TypeError):
                return False
        return hmac.compare_digest(password_ingresada.encode('utf-8'), valor_guardado.encode('utf-8'))

    def verificar_password(self, password_ingresada: str) -> bool:
        return self.comprobar_clave(password_ingresada, self.__password)

    def to_dict(self, incluir_password: bool = False) -> dict:
        data = {
            "id": self.id,
            "nombre": self.nombre,
            "correo": self.correo,
            "rol": self.rol,
            "activo": self.activo,
        }
        if incluir_password:
            data["password"] = self.__password
        return data