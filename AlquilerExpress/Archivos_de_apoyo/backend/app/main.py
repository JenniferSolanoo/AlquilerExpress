# AlquilerExpress | main
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Inicio de FastAPI y registro de las rutas de la aplicación.

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from app.routers import alquileres, auth, clientes, compras, facturas, pagos, usuarios, vehiculos, recuperacion, gestion_usuarios, operaciones_alquileres

from app.routers import cliente_portal

app = FastAPI(
    title="API Rent a Car - Paradigmas de Programación",
    version="1.0.0",
)

# Configuración de acceso a la API desde los portales web.
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Registro de los módulos expuestos por FastAPI.
app.include_router(auth.router)
app.include_router(recuperacion.router)
app.include_router(usuarios.router)
app.include_router(gestion_usuarios.router)
app.include_router(operaciones_alquileres.router)
app.include_router(clientes.router)
app.include_router(vehiculos.router)
app.include_router(compras.router)
app.include_router(alquileres.router)
app.include_router(pagos.router)
app.include_router(facturas.router)
app.include_router(cliente_portal.router)


@app.get("/")
def raiz():
    return {"mensaje": "Backend FastAPI Rent a Car activo"}