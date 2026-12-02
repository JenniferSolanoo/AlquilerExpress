# AlquilerExpress | configurar_clave_gestion
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Configuración local de la contraseña de gestión de usuarios.

"""Ejecutar una vez desde backend: python configurar_clave_gestion.py"""
import getpass
import json
from pathlib import Path

from app.models.usuario import Usuario

ruta = Path(__file__).with_name('config_gestion.local.json')
# Conserva las reglas .gitignore que ya tenga el usuario (incluyendo Brevo).
ignore = Path(__file__).resolve().parents[2] / '.gitignore'
regla = '**/config_gestion.local.json'
contenido = ignore.read_text(encoding='utf-8') if ignore.exists() else ''
if regla not in contenido.splitlines():
    ignore.write_text(contenido.rstrip() + '\n' + regla + '\n', encoding='utf-8')
print('Configurar contraseña exclusiva de Gestión de usuarios')
print('No uses la misma contraseña de tu cuenta administrativa.')
clave = getpass.getpass('Nueva clave (mínimo 12 caracteres): ')
confirmacion = getpass.getpass('Repetir clave: ')
if len(clave) < 12 or clave != confirmacion:
    raise SystemExit('ERROR: Debe tener al menos 12 caracteres y las claves deben coincidir.')
if ruta.exists():
    opcion = input('Ya existe una clave configurada. ¿Reemplazarla? (si/no): ').strip().lower()
    if opcion != 'si':
        raise SystemExit('No se modificó la configuración.')
ruta.write_text(json.dumps({'clave_hash': Usuario.crear_hash(clave)}, indent=2), encoding='utf-8')
print('Clave de gestión guardada localmente. NO subas el archivo a GitHub.')
