// AlquilerExpress | almacenamiento
// Versión: 1.0.0.0
//Christopher Escoto Calix  20231003108
// Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Manejo local de sesión, favoritos y datos de reserva.

// Lo que se guarda en el navegador: sesión, favoritos y reservas
class Almacenamiento {
    constructor() {
        this.sesionKey = "alquilerexpress_sesion";
        this.favoritosKey = "alquilerexpress_favoritos_cliente_";
        this.reservasKey = "alquilerexpress_reservas";
        this.perfilKey = "alquilerExpressPerfilDemo";
    }

    leer(clave, valorPorDefecto) {
        try {
            const texto = localStorage.getItem(clave);
            return texto ? JSON.parse(texto) : valorPorDefecto;
        } catch (error) {
            return valorPorDefecto;
        }
    }

    guardar(clave, valor) {
        localStorage.setItem(clave, JSON.stringify(valor));
    }

    iniciarSesion(respuesta) {
        this.guardar(this.sesionKey, {
            tipo: respuesta.tipo,
            datos: respuesta.datos,
            token_cliente: respuesta.token_cliente || null
        });
    }

    sesion() {
        return this.leer(this.sesionKey, null);
    }

    clienteId() {
        const sesion = this.sesion();
        return sesion && sesion.datos ? sesion.datos.id : null;
    }

    actualizarSesion(cambios) {
        const sesion = this.sesion();
        if (!sesion) return;
        this.guardar(this.sesionKey, {
            ...sesion,
            datos: { ...sesion.datos, ...cambios }
        });
    }

    cerrarSesion() {
        localStorage.removeItem(this.sesionKey);
    }

    claveFavoritos() {
        return this.favoritosKey + String(this.clienteId() ?? "sin_sesion");
    }

    favoritos() {
        return this.leer(this.claveFavoritos(), []);
    }

    esFavorito(id) {
        return this.favoritos().includes(Number(id));
    }

    establecerFavoritos(ids) {
        this.guardar(this.claveFavoritos(), [...new Set(ids.map(Number))]);
    }

    guardarReserva(reserva) {
        const lista = this.leer(this.reservasKey, []);
        lista.unshift(reserva);
        this.guardar(this.reservasKey, lista);
    }
}

window.datos = new Almacenamiento();
