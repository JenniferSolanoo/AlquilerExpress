// AlquilerExpress | api
// Versión: 1.0.0.0
// Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Comunicación HTTP del portal de clientes con FastAPI.
//Christopher Escoto Calix  20231003108

// Cliente HTTP compartido entre las páginas del portal de clientes.
class Api {
    constructor(base) {
        this.base = base;
    }

    async pedir(ruta, metodo = "GET", cuerpo, autenticado = false) {
        const opciones = { method: metodo, headers: { Accept: "application/json" } };
        if (cuerpo !== undefined) {
            opciones.headers["Content-Type"] = "application/json";
            opciones.body = JSON.stringify(cuerpo);
        }
        if (autenticado) {
            const sesion = window.datos?.sesion();
            if (!sesion || sesion.tipo !== "cliente" || !sesion.token_cliente) {
                throw new Error("Tu sesión ha vencido. Iniciá sesión nuevamente.");
            }
            opciones.headers.Authorization = "Bearer " + sesion.token_cliente;
        }

        let respuesta;
        try {
            respuesta = await fetch(this.base + ruta, opciones);
        } catch (error) {
            throw new Error("No se pudo conectar con el servidor. Verificá que FastAPI esté encendido.");
        }
        const datos = await respuesta.json().catch(() => null);
        if (!respuesta.ok) {
            const detalle = datos?.detail;
            throw new Error(typeof detalle === "string" ? detalle : "No se pudo completar la operación.");
        }
        return datos;
    }

    // El login del cliente entrega una sesión firmada, separada de la del administrador.
    login(usuario, contrasena) {
        return this.pedir("/portal-cliente/iniciar-sesion", "POST", { usuario, contrasena });
    }

    solicitarRecuperacion(correo) {
        return this.pedir("/recuperacion/solicitar", "POST", { correo });
    }

    restablecerContrasena(token, contrasenaNueva) {
        return this.pedir("/recuperacion/restablecer", "POST", {
            token, contrasena_nueva: contrasenaNueva
        });
    }

    registrarCliente(datos) {
        return this.pedir("/clientes/", "POST", datos);
    }

    obtenerCliente(id) {
        return this.pedir("/clientes/" + id);
    }

    actualizarCliente(id, datos) {
        return this.pedir("/clientes/" + id, "PUT", datos);
    }

    vehiculosDisponibles() {
        return this.pedir("/vehiculos/?disponibles=true");
    }

    calcularCosto(vehiculoId, dias) {
        return this.pedir("/vehiculos/calcular-costo", "POST", {
            vehiculo_id: vehiculoId, dias, tasa_impuesto: 0.15
        });
    }

    favoritos() {
        return this.pedir("/portal-cliente/favoritos", "GET", undefined, true);
    }

    agregarFavorito(id) {
        return this.pedir("/portal-cliente/favoritos/" + Number(id), "PUT", undefined, true);
    }

    quitarFavorito(id) {
        return this.pedir("/portal-cliente/favoritos/" + Number(id), "DELETE", undefined, true);
    }

    misReservas() {
        return this.pedir("/portal-cliente/reservas", "GET", undefined, true);
    }

    reservar(datos) {
        return this.pedir("/portal-cliente/reservas", "POST", datos, true);
    }

    pagosReserva(id) {
        return this.pedir("/portal-cliente/reservas/" + Number(id) + "/pagos", "GET", undefined, true);
    }

    pagarReserva(id, datos) {
        return this.pedir("/portal-cliente/reservas/" + Number(id) + "/pagos", "POST", datos, true);
    }

    pagarMultaReserva(id, multaId, datos) {
        return this.pedir("/portal-cliente/reservas/" + Number(id) +
            "/multas/" + Number(multaId) + "/pagar", "POST", datos, true);
    }

    cancelarReserva(id) {
        return this.pedir("/portal-cliente/reservas/" + Number(id) + "/cancelar", "PATCH", undefined, true);
    }
}

const base = window.ALQUILEREXPRESS_API_URL || "http://127.0.0.1:8000";
window.api = new Api(base);
