#!/usr/bin/env python3
"""Instala el módulo de recuperación de AlquilerExpress SIN sobrescribir restricciones existentes.

Copiar el contenido del ZIP en la raíz de AlquilerExpress y ejecutar:
    python INSTALAR_RECUPERACION.py
"""
from pathlib import Path
from shutil import copy2
import re
import sys

ROOT = Path(__file__).resolve().parent

# Todas estas entradas son ARCHIVOS NUEVOS distribuidos junto al instalador.
NEW_FILES = [
    'Portal_de_clientes/recuperarContrasena.html',
    'Portal_de_clientes/restablecerContrasena.html',
    'Archivos_de_apoyo/Clientes/recuperacion.css',
    'Archivos_de_apoyo/Javascript/Clientes/recuperacion.js',
    'Archivos_de_apoyo/backend/app/routers/recuperacion.py',
    'Archivos_de_apoyo/backend/config_brevo.ejemplo.json',
]

REL_SCHEMA = 'Archivos_de_apoyo/backend/app/schemas/alquilerexpress_schema.py'
REL_MODEL = 'Archivos_de_apoyo/backend/app/models/cliente.py'
REL_MAIN = 'Archivos_de_apoyo/backend/app/main.py'
REL_API = 'Archivos_de_apoyo/Javascript/Clientes/api.js'
REL_LOGIN = 'Portal_de_clientes/inicio.html'
REL_CSS = 'Archivos_de_apoyo/Clientes/inicio.css'
REL_GIT = '.gitignore'

SCHEMA_BLOCK = '''class SolicitarRestablecimiento(BaseModel):
    correo: EmailStr


class ConfirmarRestablecimiento(BaseModel):
    token: str = Field(min_length=40, max_length=256)
    contrasena_nueva: str = Field(min_length=8, max_length=128)


'''
API_BLOCK = '''    solicitarRecuperacion(correo) {
        return this.pedir("/recuperacion/solicitar", "POST", { correo });
    }

    restablecerContrasena(token, contrasenaNueva) {
        return this.pedir("/recuperacion/restablecer", "POST", {
            token,
            contrasena_nueva: contrasenaNueva
        });
    }

'''
LOGIN_BLOCK = '''            <a class="enlace-recuperacion" href="recuperarContrasena.html">¿Olvidaste tu contraseña?</a>

'''
CSS_BLOCK = '''
/* Enlace a la recuperación del cliente */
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
'''
GIT_BLOCK = '''
# Configuraciones privadas y tokens de recuperación
Archivos_de_apoyo/backend/config_brevo.local.json
Archivos_de_apoyo/backend/config_correo.local.json
Archivos_de_apoyo/backend/app/database/data/recuperaciones.json
'''


def must_replace(text: str, before: str, after: str, filename: str) -> str:
    if before not in text:
        raise ValueError(f'No encontré el punto de inserción requerido en {filename}: {before[:60]!r}')
    return text.replace(before, after, 1)


def patch_model(text: str) -> str:
    if 'Usuario.comprobar_clave(password_ingresada, self.__password)' in text:
        return text
    text = must_replace(text, 'return self.__password == password_ingresada',
                        'return Usuario.comprobar_clave(password_ingresada, self.__password)', REL_MODEL)
    if 'from app.models.usuario import Usuario' not in text:
        text = must_replace(text,'from app.models.persona import Persona',
                            'from app.models.persona import Persona\nfrom app.models.usuario import Usuario', REL_MODEL)
    return text


def patch_schema(text: str) -> str:
    if 'class SolicitarRestablecimiento' in text and 'class ConfirmarRestablecimiento' in text:
        return text
    text = must_replace(text, 'class UsuarioCreate(BaseModel):', SCHEMA_BLOCK+'class UsuarioCreate(BaseModel):', REL_SCHEMA)
    text = re.sub(r'^from pydantic import (.*)$', lambda m: m.group(0) if re.search(r'\bField\b',m.group(1)) else m.group(0)+', Field', text, count=1, flags=re.M)
    if not re.search(r'^from pydantic import .*\bField\b', text, re.M):
        raise ValueError('No encontré la importación de Pydantic en el schema')
    return text


def patch_main(text: str) -> str:
    if 'app.include_router(recuperacion.router)' in text:
        return text
    match=re.search(r'^from app\.routers import (.+)$',text,flags=re.M)
    if not match:
        raise ValueError('No encontré la lista de routers de FastAPI')
    if 'recuperacion' not in match.group(1).split(', '):
        text=text.replace(match.group(0),match.group(0)+', recuperacion',1)
    return must_replace(text,'app.include_router(auth.router)',
                        'app.include_router(auth.router)\napp.include_router(recuperacion.router)',REL_MAIN)


def patch_api(text: str) -> str:
    if 'solicitarRecuperacion(correo)' in text:
        return text
    return must_replace(text,'    registrarCliente(datos) {', API_BLOCK+'    registrarCliente(datos) {',REL_API)


def patch_login(text: str) -> str:
    if 'href="recuperarContrasena.html"' in text:
        return text
    needle='''            <button type="submit">
                Iniciar sesión
            </button>'''
    return must_replace(text,needle,LOGIN_BLOCK+needle,REL_LOGIN)


def patch_css(text: str) -> str:
    return text if '/* Enlace a la recuperación del cliente */' in text else text+'\n'+CSS_BLOCK


def patch_git(text: str) -> str:
    return text if 'config_brevo.local.json' in text else text+'\n'+GIT_BLOCK


def main() -> int:
    print('Instalando Recuperación por correo | AlquilerExpress')
    if not (ROOT/'Portal_de_clientes/inicio.html').is_file():
        print('ERROR: coloca el instalador en la carpeta principal AlquilerExpress, junto a Portal_de_clientes.')
        return 1
    faltantes=[x for x in NEW_FILES if not (ROOT/x).is_file()]
    if faltantes:
        print('ERROR: faltan los archivos nuevos: '+', '.join(faltantes))
        return 1
    acciones={REL_SCHEMA:patch_schema,REL_MODEL:patch_model,REL_MAIN:patch_main,
              REL_API:patch_api,REL_LOGIN:patch_login,REL_CSS:patch_css,REL_GIT:patch_git}
    modificaciones={}
    try:
        # Evaluar TODOS los cambios antes de escribir archivos.
        for nombre,fn in acciones.items():
            ruta=ROOT/nombre
            anterior=ruta.read_text(encoding='utf-8') if ruta.exists() else ''
            nuevo=fn(anterior)
            if nuevo!=anterior:
                modificaciones[nombre]=(ruta,anterior,nuevo)
    except (ValueError,OSError,UnicodeError) as error:
        print('ERROR sin modificar archivos:',error)
        return 1
    try:
        for nombre,(ruta,anterior,nuevo) in modificaciones.items():
            copia=ruta.with_suffix(ruta.suffix+'.bak_recuperacion')
            if ruta.exists() and not copia.exists():
                copy2(ruta,copia)
            ruta.write_text(nuevo,encoding='utf-8')
            print('Actualizado:',nombre)
    except OSError as error:
        print('ERROR de escritura:',error)
        print('Se guardaron copias .bak_recuperacion de los archivos modificados.')
        return 1
    print('Instalación terminada: '+str(len(modificaciones))+' archivos actualizados.')
    print('Ahora configura Archivos_de_apoyo/backend/config_brevo.local.json (copia de config_brevo.ejemplo.json).')
    print('Reinicia FastAPI y recarga la página de clientes.')
    return 0

if __name__=='__main__':
    sys.exit(main())
