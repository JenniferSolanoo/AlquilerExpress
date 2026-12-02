
"""
Proyecto: AlquilerExpress
Versión: 1.0.0.0
Autor: Ing. Jennifer Amalia Solano Rodriguez
Cuenta: 20241000883

Descripción:
Registra el módulo del portal de clientes en FastAPI,
habilitando las funciones de inicio de sesión, favoritos
y reservas sin modificar las rutas existentes.
"""

from __future__ import annotations

import ast
from pathlib import Path


# Rutas de los archivos necesarios para la configuración.
RAIZ = Path(__file__).resolve().parent
MAIN = RAIZ / "Archivos_de_apoyo" / "backend" / "app" / "main.py"
RUTAS = RAIZ / "Archivos_de_apoyo" / "backend" / "app" / "routers" / "cliente_portal.py"
SEGURIDAD = RAIZ / "Archivos_de_apoyo" / "backend" / "app" / "seguridad_cliente.py"


def instalar() -> None:
    """Integra el módulo de clientes en la aplicación FastAPI."""

    # Comprueba que los archivos requeridos estén disponibles.
    for archivo in (MAIN, RUTAS, SEGURIDAD):
        if not archivo.is_file():
            raise SystemExit(
                f"No se encontró el archivo: {archivo}. "
                "Verifique la estructura del proyecto."
            )

    actual = MAIN.read_text(encoding="utf-8")

    # Valida la sintaxis antes de modificar el archivo principal.
    try:
        ast.parse(actual, filename=str(MAIN))
    except SyntaxError as error:
        raise SystemExit(
            f"Error de sintaxis en main.py: {error}. "
            "No se realizaron modificaciones."
        )

    nuevo = actual

    # Incorpora el módulo únicamente si todavía no está importado.
    if "from app.routers import cliente_portal" not in nuevo:
        inicio_app = nuevo.find("app = FastAPI(")

        if inicio_app == -1:
            raise SystemExit(
                "No se encontró la inicialización de FastAPI en main.py."
            )

        nuevo = (
            nuevo[:inicio_app]
            + "from app.routers import cliente_portal\n\n"
            + nuevo[inicio_app:]
        )

    # Registra las rutas del cliente sin duplicar configuraciones.
    if "app.include_router(cliente_portal.router)" not in nuevo:
        lineas = nuevo.splitlines(keepends=True)

        posiciones = [
            i
            for i, linea in enumerate(lineas)
            if "app.include_router(" in linea
            and not linea.lstrip().startswith("#")
        ]

        if not posiciones:
            raise SystemExit(
                "No se encontraron rutas registradas en main.py."
            )

        lineas.insert(
            posiciones[-1] + 1,
            "app.include_router(cliente_portal.router)\n"
        )

        nuevo = "".join(lineas)

    # Verifica que el contenido actualizado conserve una sintaxis válida.
    try:
        ast.parse(nuevo, filename=str(MAIN))
    except SyntaxError as error:
        raise SystemExit(
            f"Error al registrar el módulo: {error}. "
            "No se realizaron modificaciones."
        )

    if nuevo != actual:
        # Conserva una copia del archivo antes de actualizarlo.
        respaldo = MAIN.with_name("main.py.bak_login_cliente")

        if not respaldo.exists():
            respaldo.write_text(actual, encoding="utf-8")

        MAIN.write_text(nuevo, encoding="utf-8")

        print("Módulo del portal de clientes registrado correctamente.")
    else:
        print("El módulo de clientes ya se encuentra registrado.")

    # Excluye del control de versiones los archivos de datos privados.
    ignorar = RAIZ / ".gitignore"

    reglas = (
        "Archivos_de_apoyo/backend/config_portal_cliente.local.json",
        "Archivos_de_apoyo/backend/app/database/data/favoritos_clientes.json",
    )

    texto = ignorar.read_text(encoding="utf-8") if ignorar.exists() else ""

    faltantes = [
        regla
        for regla in reglas
        if regla not in texto.splitlines()
    ]

    if faltantes:
        with ignorar.open("a", encoding="utf-8") as archivo:
            archivo.write(
                "\n# Archivos privados del portal de clientes\n"
                + "\n".join(faltantes)
                + "\n"
            )

    print("Reinicie FastAPI para aplicar los cambios.")


if __name__ == "__main__":
    instalar()
