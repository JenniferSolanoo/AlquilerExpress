
"""
Proyecto: AlquilerExpress
Versión: 1.0.0.0
Autor: Ing. Jennifer Amalia Solano Rodriguez
Cuenta: 20241000883

Descripción:
Instala el módulo de recuperación de contraseñas mediante
correo electrónico, integrando sus rutas, modelos, formularios
y configuraciones con los archivos existentes del sistema.
"""

from pathlib import Path
from shutil import copy2
import re
import sys


ROOT = Path(__file__).resolve().parent

# Archivos necesarios para la recuperación de contraseñas.
NEW_FILES = [
    "Portal_de_clientes/recuperarContrasena.html",
    "Portal_de_clientes/restablecerContrasena.html",
    "Archivos_de_apoyo/Clientes/recuperacion.css",
    "Archivos_de_apoyo/Javascript/Clientes/recuperacion.js",
    "Archivos_de_apoyo/backend/app/routers/recuperacion.py",
    "Archivos_de_apoyo/backend/config_brevo.ejemplo.json",
]

REL_SCHEMA = "Archivos_de_apoyo/backend/app/schemas/alquilerexpress_schema.py"
REL_MODEL = "Archivos_de_apoyo/backend/app/models/cliente.py"
REL_MAIN = "Archivos_de_apoyo/backend/app/main.py"
REL_API = "Archivos_de_apoyo/Javascript/Clientes/api.js"
REL_LOGIN = "Portal_de_clientes/inicio.html"
REL_CSS = "Archivos_de_apoyo/Clientes/inicio.css"
REL_GIT = ".gitignore"


SCHEMA_BLOCK = """class SolicitarRestablecimiento(BaseModel):
    correo: EmailStr


class ConfirmarRestablecimiento(BaseModel):
    token: str = Field(min_length=40, max_length=256)
    contrasena_nueva: str = Field(min_length=8, max_length=128)


"""

API_BLOCK = """    solicitarRecuperacion(correo) {
        return this.pedir("/recuperacion/solicitar", "POST", { correo });
    }

    restablecerContrasena(token, contrasenaNueva) {
        return this.pedir("/recuperacion/restablecer", "POST", {
            token,
            contrasena_nueva: contrasenaNueva
        });
    }

"""

LOGIN_BLOCK = """            <a class="enlace-recuperacion" href="recuperarContrasena.html">¿Olvidaste tu contraseña?</a>

"""

CSS_BLOCK = """
/* Enlace para recuperar la contraseña */
.inicio:not(.crear-cuenta) .enlace-recuperacion {
    align-self: flex-end;
    color: #945A73;
    font: 600 13px 'Montserrat', sans-serif;
    text-decoration: none;
    margin-top: -4px;
}
.inicio:not(.crear-cuenta) .enlace-recuperacion:hover,
.inicio:not(.crear-cuenta) .enlace-recuperacion:focus-visible {
    color: #783E58;
    text-decoration: underline;
}
"""

GIT_RULES = [
    "Archivos_de_apoyo/backend/config_brevo.local.json",
    "Archivos_de_apoyo/backend/config_correo.local.json",
    "Archivos_de_apoyo/backend/app/database/data/recuperaciones.json",
]


def must_replace(texto, anterior, nuevo, archivo):
    """Reemplaza un fragmento requerido dentro de un archivo."""
    if anterior not in texto:
        raise ValueError(
            f"No se encontró el punto de inserción en {archivo}: {anterior[:60]}"
        )

    return texto.replace(anterior, nuevo, 1)


def patch_model(texto):
    """Actualiza la validación de contraseñas del cliente."""
    if "Usuario.comprobar_clave(password_ingresada, self.__password)" in texto:
        return texto

    texto = must_replace(
        texto,
        "return self.__password == password_ingresada",
        "return Usuario.comprobar_clave(password_ingresada, self.__password)",
        REL_MODEL
    )

    if "from app.models.usuario import Usuario" not in texto:
        texto = must_replace(
            texto,
            "from app.models.persona import Persona",
            "from app.models.persona import Persona\nfrom app.models.usuario import Usuario",
            REL_MODEL
        )

    return texto


def patch_schema(texto):
    """Agrega los esquemas para solicitar y confirmar la recuperación."""
    if (
        "class SolicitarRestablecimiento" in texto
        and "class ConfirmarRestablecimiento" in texto
    ):
        return texto

    texto = must_replace(
        texto,
        "class UsuarioCreate(BaseModel):",
        SCHEMA_BLOCK + "class UsuarioCreate(BaseModel):",
        REL_SCHEMA
    )

    importacion = re.search(
        r"^from pydantic import (.*)$",
        texto,
        flags=re.M
    )

    if not importacion:
        raise ValueError("No se encontró la importación de Pydantic.")

    campos = importacion.group(1).split(",")

    if "Field" not in [campo.strip() for campo in campos]:
        texto = texto.replace(
            importacion.group(0),
            importacion.group(0) + ", Field",
            1
        )

    return texto


def patch_main(texto):
    """Registra las rutas de recuperación en FastAPI."""
    if "app.include_router(recuperacion.router)" in texto:
        return texto

    importacion = re.search(
        r"^from app\.routers import (.+)$",
        texto,
        flags=re.M
    )

    if not importacion:
        raise ValueError("No se encontró la importación de routers.")

    routers = importacion.group(1).split(",")

    if "recuperacion" not in [router.strip() for router in routers]:
        texto = texto.replace(
            importacion.group(0),
            importacion.group(0) + ", recuperacion",
            1
        )

    texto = must_replace(
        texto,
        "app.include_router(auth.router)",
        "app.include_router(auth.router)\napp.include_router(recuperacion.router)",
        REL_MAIN
    )

    return texto


def patch_api(texto):
    """Agrega las solicitudes de recuperación a la API del cliente."""
    if "solicitarRecuperacion(correo)" in texto:
        return texto

    return must_replace(
        texto,
        "    registrarCliente(datos) {",
        API_BLOCK + "    registrarCliente(datos) {",
        REL_API
    )


def patch_login(texto):
    """Incorpora el enlace de recuperación en el inicio de sesión."""
    if 'href="recuperarContrasena.html"' in texto:
        return texto

    boton = """            <button type="submit">
                Iniciar sesión
            </button>"""

    return must_replace(
        texto,
        boton,
        LOGIN_BLOCK + boton,
        REL_LOGIN
    )


def patch_css(texto):
    """Agrega los estilos del enlace de recuperación."""
    if "/* Enlace para recuperar la contraseña */" in texto:
        return texto

    if "/* Enlace a la recuperación del cliente */" in texto:
        return texto

    return texto + "\n" + CSS_BLOCK


def patch_git(texto):
    """Excluye los archivos privados del control de versiones."""
    faltantes = []

    for regla in GIT_RULES:
        if regla not in texto.splitlines():
            faltantes.append(regla)

    if not faltantes:
        return texto

    texto = texto.rstrip("\n")
    texto += "\n\n# Configuraciones privadas de recuperación\n"

    for regla in faltantes:
        texto += regla + "\n"

    return texto


def main():
    """Comprueba los archivos e instala el módulo de recuperación."""
    print("Instalando módulo de recuperación de contraseñas.")

    # Verifica que el instalador esté en la carpeta principal.
    if not (ROOT / REL_LOGIN).is_file():
        print("Error: no se encontró la carpeta Portal_de_clientes.")
        return 1

    # Comprueba que estén disponibles los archivos del módulo.
    faltantes = []

    for nombre in NEW_FILES:
        if not (ROOT / nombre).is_file():
            faltantes.append(nombre)

    if faltantes:
        print("Error: faltan archivos del módulo.")

        for nombre in faltantes:
            print(nombre)

        return 1

    # Relaciona cada archivo con la función que realiza su modificación.
    acciones = {
        REL_SCHEMA: patch_schema,
        REL_MODEL: patch_model,
        REL_MAIN: patch_main,
        REL_API: patch_api,
        REL_LOGIN: patch_login,
        REL_CSS: patch_css,
        REL_GIT: patch_git,
    }

    modificaciones = {}

    # Prepara todos los cambios antes de escribir los archivos.
    try:
        for nombre, funcion in acciones.items():
            ruta = ROOT / nombre

            if ruta.exists():
                anterior = ruta.read_text(encoding="utf-8")
            else:
                anterior = ""

            nuevo = funcion(anterior)

            if nuevo != anterior:
                modificaciones[nombre] = (ruta, anterior, nuevo)

    except (ValueError, OSError, UnicodeError) as error:
        print("Error al preparar la instalación:", error)
        return 1

    # Crea respaldos y guarda los archivos modificados.
    try:
        for nombre, datos in modificaciones.items():
            ruta, anterior, nuevo = datos

            copia = ruta.with_suffix(
                ruta.suffix + ".bak_recuperacion"
            )

            if ruta.exists() and not copia.exists():
                copy2(ruta, copia)

            ruta.write_text(nuevo, encoding="utf-8")
            print("Actualizado:", nombre)

    except OSError as error:
        print("Error al guardar los archivos:", error)
        print("Revise las copias de seguridad .bak_recuperacion.")
        return 1

    print(
        "Instalación finalizada:",
        len(modificaciones),
        "archivos actualizados."
    )

    print("Configure config_brevo.local.json para el envío de correos.")
    print("Reinicie FastAPI para aplicar los cambios.")

    return 0


if __name__ == "__main__":
    sys.exit(main())
