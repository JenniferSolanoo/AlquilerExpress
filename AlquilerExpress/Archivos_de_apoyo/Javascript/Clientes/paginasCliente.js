// AlquilerExpress | paginasCliente
// Versión: 1.0.0.0
// Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Pantallas de favoritos, reservas y pagos personales.
//Christopher Escoto Calix  20231003108

// Pantallas de favoritos y reservas. Los datos se consultan por cuenta, no por navegador.
class PaginasCliente {
    constructor() {
        this.seccion = document.body.dataset.seccion;
        this.contenedor = document.getElementById("contenidoCliente");
        this.mensaje = document.getElementById("mensajeCliente");
        this.modalPago = null;
        this.pagoReferencia = null;
        this.referenciasMultas = new Map();
    }

    iniciar() {
        const sesion = window.datos.sesion();
        if (!sesion || sesion.tipo !== "cliente" || !sesion.token_cliente) {
            window.location.replace("inicio.html");
            return;
        }
        const menu = document.querySelector(".menu-lateral");
        document.querySelector(".boton-menu")?.addEventListener("click", () => {
            // En móvil el menú original es una barra desplazable, no una capa flotante.
            menu?.scrollIntoView({ behavior: "smooth", block: "nearest" });
            menu?.querySelector("a.activo")?.focus({ preventScroll: true });
        });
        document.querySelectorAll('a[href="inicio.html"]').forEach(enlace => {
            enlace.addEventListener("click", () => window.datos.cerrarSesion());
        });
        this.contenedor.addEventListener("click", evento => this.procesarClick(evento));
        this.crearModalPago();
        this.cargar().then(() => {
            const id = Number(new URLSearchParams(location.search).get("pagar"));
            if (this.seccion === "reservas" && Number.isSafeInteger(id) && id > 0) {
                this.abrirPago(id);
            }
        });
    }

    avisar(texto, error = false) {
        this.mensaje.textContent = texto;
        this.mensaje.classList.toggle("mensaje-error", error);
        this.mensaje.hidden = !texto;
    }

    async cargar() {
        this.avisar("");
        this.contenedor.innerHTML = '<p class="cliente-cargando">Cargando información...</p>';
        try {
            if (this.seccion === "favoritos") {
                await this.cargarFavoritos();
            } else {
                await this.cargarReservas();
            }
        } catch (error) {
            this.contenedor.innerHTML = "";
            this.avisar(error.message, true);
        }
    }
// Muestra los favoritos asociados a la sesión activa.

    async cargarFavoritos() {
        const datos = await window.api.favoritos();
        window.datos.establecerFavoritos(datos.ids);
        const vehiculos = datos.vehiculos.map(item => new Vehiculo(item));
        if (!vehiculos.length) {
            this.contenedor.innerHTML = this.vacio(
                "Todavía no tenés favoritos",
                "Guardá tus automóviles preferidos usando el corazón de cada tarjeta.",
                "Ver vehículos");
            window.lucide?.createIcons();
            return;
        }
        this.contenedor.innerHTML = `<div class="contenedor-vehiculos">${vehiculos
            .map(vehiculo => vehiculo.tarjeta(true, "favoritos")).join("")}</div>`;
        this.contenedor.querySelectorAll(".imagen-vehiculo img").forEach(imagen => {
            imagen.addEventListener("error", () => { imagen.src = Vehiculo.imagenPorDefecto(); }, {once: true});
        });
        window.lucide?.createIcons();
    }

    async cargarReservas() {
        const reservas = await window.api.misReservas();
        if (!reservas.length) {
            this.contenedor.innerHTML = this.vacio(
                "Aún no tenés reservas",
                "Cuando reservés un automóvil, aparecerá aquí junto con su factura.",
                "Buscar un vehículo");
            window.lucide?.createIcons();
            return;
        }
        this.contenedor.innerHTML = `<div class="grid-reservas">${reservas.map(r => this.tarjetaReserva(r)).join("")}</div>`;
        this.contenedor.querySelectorAll(".reserva-foto").forEach(imagen => {
            imagen.addEventListener("error", () => { imagen.src = Vehiculo.imagenPorDefecto(); }, {once: true});
        });
        window.lucide?.createIcons();
    }

    vacio(titulo, mensaje, enlace) {
        return `<div class="cliente-vacio">
          <i data-lucide="car-front"></i>
          <h2>${escapar(titulo)}</h2><p>${escapar(mensaje)}</p>
          <a class="boton-detalles" href="portalClientes.html#vehiculos">${escapar(enlace)}</a>
        </div>`;
    }

    fecha(texto) {
        if (!texto) return "Sin registrar";
        const s = String(texto);
        const [fecha, hora] = s.split("T");
        return escapar(fecha + (hora ? " · " + hora.slice(0, 5) : ""));
    }

    dinero(monto) {
        return "L " + Number(monto || 0).toLocaleString("es-HN", {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    tarjetaReserva(reserva) {
        const estados = {
            confirmado: "Confirmada", activo: "Activa", en_curso: "En curso",
            atrasado: "Atrasada", devuelto: "Devuelta", finalizado: "Finalizada",
            cancelado: "Cancelada", no_presentado: "No presentado"
        };
        const estadoOriginal = String(reserva.estado || "confirmado");
        const estado = estadoOriginal === "activo" && !reserva.fecha_entrega_real
            ? "confirmado" : estadoOriginal;
        const nombre = [reserva.vehiculo?.marca, reserva.vehiculo?.modelo].filter(Boolean).join(" ") || "Vehículo";
        const imagen = new Vehiculo(reserva.vehiculo || {}).foto();
        const factura = reserva.factura;
        const cancelable = ["confirmado", "activo"].includes(estado) &&
            !reserva.fecha_entrega_real && new Date(reserva.fecha_inicio) > new Date();
        const total = factura?.total ?? reserva.total;
        const multasVigentes = (reserva.multas || []).filter(m => !m.anulada);
        const multasTotal = multasVigentes.reduce((acc, m) => acc + Number(m.monto || 0), 0);
        const multasPendientes = multasVigentes
            .filter(m => !m.pagada).reduce((acc, m) => acc + Number(m.monto || 0), 0);
        const puedePagar = factura && !["cancelado"].includes(estado) &&
            (!["pagada", "anulada"].includes(factura.estado_pago) || multasPendientes > 0);
        return `<article class="reserva-tarjeta">
          <div class="reserva-tarjeta-imagen"><img class="reserva-foto" src="${escapar(imagen)}" alt="${escapar(nombre)}" loading="lazy"></div>
          <div class="reserva-tarjeta-cuerpo">
            <div class="reserva-cabecera"><span class="reserva-codigo">Reserva #${Number(reserva.id)}</span>
              <span class="reserva-estado estado-${escapar(estado)}">${escapar(estados[estado] || estado)}</span></div>
            <h2>${escapar(nombre)}</h2>
            <p class="reserva-placa">${reserva.vehiculo?.placa ? "Placa: " + escapar(reserva.vehiculo.placa) : ""}</p>
            <div class="reserva-campos">
              <div><small>Recogida</small><strong>${this.fecha(reserva.fecha_inicio)}</strong></div>
              <div><small>Devolución</small><strong>${this.fecha(reserva.fecha_fin)}</strong></div>
              <div><small>Duración</small><strong>${Number(reserva.dias)} días</strong></div>
              <div><small>Factura</small><strong>${escapar(factura?.numero || "Pendiente")}</strong></div>
              <div><small>Pago</small><strong>${escapar(multasPendientes > 0 && factura?.estado_pago === "pagada" ? "Multa pendiente" : (factura?.estado_pago || "Pendiente"))}</strong></div>
              <div><small>Total del alquiler</small><strong>${escapar(this.dinero(total))}</strong></div>
              ${multasTotal > 0 ? `<div><small>Multas vigentes</small><strong>${this.dinero(multasTotal)}</strong></div>
              <div><small>Total con multas</small><strong>${this.dinero(Number(total || 0) + multasTotal)}</strong></div>
              <div><small>Multas pendientes</small><strong>${this.dinero(multasPendientes)}</strong></div>` : ""}
            </div>
            <div class="reserva-pie">
              <p>Pagos de demostración, sin cargos bancarios reales.</p>
              <div class="reserva-botones">
                ${factura ? `<button class="cliente-btn-secundario" data-pagos="${Number(reserva.id)}">${puedePagar ? "Pagar (simulado)" : "Ver pagos"}</button>` : ""}
                ${cancelable && (!factura || ["pendiente", "sin_pagar"].includes(factura.estado_pago)) ? `<button class="cliente-btn-secundario" data-cancelar="${Number(reserva.id)}">Cancelar reserva</button>` : ""}
              </div>
            </div>
          </div>
        </article>`;
    }

    crearModalPago() {
        if (this.seccion !== "reservas") return;
        const dialogo = document.createElement("dialog");
        dialogo.className = "cliente-pago-modal";
        dialogo.setAttribute("aria-labelledby", "tituloPago");
        dialogo.innerHTML = `
          <div class="cliente-pago-cabecera">
            <div><span class="pago-etiqueta">ALQUILEREXPRESS</span>
              <h2 id="tituloPago">Pago de demostración</h2></div>
            <button type="button" class="cliente-pago-x" aria-label="Cerrar">×</button>
          </div>
          <p class="cliente-pago-aviso">Esta operación es una simulación académica. No se cobra dinero ni se solicita información bancaria.</p>
          <div id="clienteResumenPago" class="cliente-pago-resumen"></div>
          <section class="cliente-pago-multas" id="clienteSeccionMultas" hidden>
            <h3>Detalle de multas</h3>
            <div id="clienteDetalleMultas"></div>
            <div class="cliente-pago-multas-accion" id="clienteMultasAccion" hidden>
              <label for="clienteMetodoMulta">Método simulado para pagar multas</label>
              <select id="clienteMetodoMulta">
                <option value="tarjeta_simulada">Tarjeta (simulación)</option>
                <option value="transferencia_simulada">Transferencia (simulación)</option>
                <option value="efectivo_simulado">Efectivo (simulación)</option>
              </select>
            </div>
          </section>
          <form id="clienteFormularioPago" class="cliente-pago-formulario">
            <label for="clienteMontoPago">Monto que deseás abonar al alquiler (L)</label>
            <input id="clienteMontoPago" name="monto" type="number" min="0.01" step="0.01" required>
            <label for="clienteMetodoPago">Método simulado</label>
            <select id="clienteMetodoPago" name="metodo" required>
              <option value="tarjeta_simulada">Tarjeta (simulación)</option>
              <option value="transferencia_simulada">Transferencia (simulación)</option>
              <option value="efectivo_simulado">Efectivo (simulación)</option>
            </select>
            <div class="cliente-pago-acciones">
              <button type="button" class="cliente-btn-secundario cliente-pago-cerrar">Cerrar</button>
              <button type="submit" class="cliente-pago-confirmar">Confirmar pago simulado</button>
            </div>
          </form>
          <p id="clientePagoMensaje" class="cliente-pago-mensaje" role="status" aria-live="polite"></p>
          <section class="cliente-pago-historial" aria-label="Historial de pagos">
            <h3>Historial de pagos</h3>
            <div id="clienteListaPagos"></div>
          </section>`;
        document.body.appendChild(dialogo);
        dialogo.querySelector(".cliente-pago-x").onclick = () => dialogo.close();
        dialogo.querySelector(".cliente-pago-cerrar").onclick = () => dialogo.close();
        dialogo.addEventListener("click", e => { if (e.target === dialogo) dialogo.close(); });
        dialogo.querySelector("#clienteFormularioPago").addEventListener("submit", e => this.confirmarPago(e));
        dialogo.querySelector("#clienteDetalleMultas").addEventListener("click", e => {
            const boton = e.target.closest("[data-pagar-multa]");
            if (boton) this.pagarMulta(boton);
        });
        this.modalPago = dialogo;
    }
    
    async abrirPago(id) {
        if (!this.modalPago) return;
        this.alquilerPagoId = id;
        this.pagoReferencia = null;
        this.referenciasMultas.clear();
        this.modalPago.querySelector("#clientePagoMensaje").textContent = "";
        this.modalPago.querySelector("#clientePagoMensaje").classList.remove("exito");
        this.modalPago.querySelector("#clienteResumenPago").textContent = "Cargando factura...";
        this.modalPago.querySelector("#clienteListaPagos").replaceChildren();
        if (!this.modalPago.open) this.modalPago.showModal();
        await this.actualizarPago();
    }
    
    async actualizarPago() {
        const dialogo = this.modalPago;
        const mensaje = dialogo.querySelector("#clientePagoMensaje");
        try {
            const datos = await window.api.pagosReserva(this.alquilerPagoId);
            const factura = datos.factura;
            dialogo.querySelector("#clienteResumenPago").innerHTML = `
              <div><small>Factura</small><strong>${escapar(factura.numero)}</strong></div>
              <div><small>Estado general</small><strong>${escapar(factura.estado_pago)}</strong></div>
              <div><small>Subtotal del alquiler</small><strong>${this.dinero(factura.subtotal)}</strong></div>
              <div><small>Impuesto del alquiler</small><strong>${this.dinero(factura.impuesto)}</strong></div>
              <div><small>Total del alquiler</small><strong>${this.dinero(factura.total_alquiler)}</strong></div>
              <div><small>Multas vigentes</small><strong>${this.dinero(factura.total_multas)}</strong></div>
              <div class="pago-total-general"><small>Total con multas</small><strong>${this.dinero(factura.total)}</strong></div>
              <div><small>Abonado al alquiler</small><strong>${this.dinero(factura.abonado_alquiler)}</strong></div>
              <div><small>Multas ya cobradas</small><strong>${this.dinero(factura.multas_cobradas)}</strong></div>
              <div><small>Abonado en total</small><strong>${this.dinero(factura.abonado)}</strong></div>
              <div class="pago-saldo"><small>Saldo total pendiente</small><strong>${this.dinero(factura.saldo)}</strong></div>`;
            const multas = datos.multas || [];
            const seccionMultas = dialogo.querySelector("#clienteSeccionMultas");
            const accionMultas = dialogo.querySelector("#clienteMultasAccion");
            seccionMultas.hidden = multas.length === 0;
            accionMultas.hidden = !datos.permite_pago || !multas.some(m => !m.pagada);
            dialogo.querySelector("#clienteDetalleMultas").innerHTML = multas.map(m => `
              <div class="cliente-multa-fila">
                <div class="cliente-multa-info">
                  <strong>${escapar(m.motivo)}</strong>
                  <small>Multa #${Number(m.id)} · ${m.pagada ? "Cobrada" : "Pendiente"}</small>
                </div>
                <div class="cliente-multa-importe">
                  <strong>${this.dinero(m.monto)}</strong>
                  ${!m.pagada && datos.permite_pago
                    ? `<button class="cliente-btn-secundario" data-pagar-multa="${Number(m.id)}">Pagar multa</button>`
                    : ""}
                </div>
              </div>`).join("");
            const lista = dialogo.querySelector("#clienteListaPagos");
            const historial = [
              ...datos.pagos.map(p => `
                <div class="cliente-pago-registro">
                  <div><strong>Alquiler · ${this.dinero(p.monto)}</strong>
                    <small>${escapar(p.fecha)} · ${escapar(this.nombreMetodo(p.metodo))}</small></div>
                  <span>Simulado</span>
                </div>`),
              ...multas.filter(m => m.pagada).map(m => `
                <div class="cliente-pago-registro">
                  <div><strong>Multa #${Number(m.id)} · ${this.dinero(m.monto)}</strong>
                    <small>${escapar(m.fecha_pago || "Fecha no registrada")} · ${escapar(m.metodo_pago
                      ? this.nombreMetodo(m.metodo_pago) : "Registrado por administración")}</small></div>
                  <span>Cobrada</span>
                </div>`),
            ];
            lista.innerHTML = historial.length ? historial.join("")
                : '<p class="cliente-pago-sin-historial">Aún no hay pagos registrados.</p>';
            const monto = dialogo.querySelector("#clienteMontoPago");
            const formulario = dialogo.querySelector("#clienteFormularioPago");
            const activo = datos.permite_pago && Number(factura.saldo_alquiler) >= .01;
            formulario.hidden = !activo;
            if (activo) {
                monto.max = Number(factura.saldo_alquiler).toFixed(2);
                monto.value = Number(factura.saldo_alquiler).toFixed(2);
                mensaje.textContent = "";
            }
        } catch (error) {
            dialogo.querySelector("#clienteResumenPago").textContent = "No se pudo consultar la factura.";
            dialogo.querySelector("#clienteFormularioPago").hidden = true;
            mensaje.textContent = error.message;
            mensaje.classList.remove("exito");
        }
    }

    async pagarMulta(boton) {
        const multaId = Number(boton.dataset.pagarMulta);
        const mensaje = this.modalPago.querySelector("#clientePagoMensaje");
        const metodo = this.modalPago.querySelector("#clienteMetodoMulta").value;
        if (!this.referenciasMultas.has(multaId)) {
            this.referenciasMultas.set(multaId, window.crypto?.randomUUID?.() ||
                `multa-${Date.now()}-${Math.random().toString(36).slice(2)}`);
        }
        boton.disabled = true;
        boton.textContent = "Registrando...";
        try {
            await window.api.pagarMultaReserva(this.alquilerPagoId, multaId, {
                metodo, referencia: this.referenciasMultas.get(multaId),
            });
            this.referenciasMultas.delete(multaId);
            await this.cargarReservas();
            await this.actualizarPago();
            mensaje.textContent = `Pago de demostración de la multa #${multaId} registrado.`;
            mensaje.classList.add("exito");
        } catch (error) {
            mensaje.textContent = error.message;
            mensaje.classList.remove("exito");
            boton.disabled = false;
            boton.textContent = "Pagar multa";
        }
    }

    nombreMetodo(metodo) {
        return ({ tarjeta_simulada: "Tarjeta", transferencia_simulada: "Transferencia",
            efectivo_simulado: "Efectivo" })[metodo] || "Pago";
    }
    
    async confirmarPago(evento) {
        evento.preventDefault();
        const formulario = evento.currentTarget;
        const boton = formulario.querySelector('[type="submit"]');
        const mensaje = this.modalPago.querySelector("#clientePagoMensaje");
        const monto = formulario.elements.monto.value;
        if (!Number.isFinite(Number(monto)) || Number(monto) <= 0) {
            mensaje.textContent = "Ingresá un monto válido.";
            return;
        }
        // La referencia evita registrar el mismo intento dos veces por un reenvío de red.
        if (!this.pagoReferencia) {
            this.pagoReferencia = window.crypto?.randomUUID?.() ||
                `pago-${Date.now()}-${Math.random().toString(36).slice(2)}`;
        }
        boton.disabled = true;
        boton.textContent = "Registrando...";
        try {
            const resultado = await window.api.pagarReserva(this.alquilerPagoId, {
                monto: Number(monto), metodo: formulario.elements.metodo.value,
                referencia: this.pagoReferencia,
            });
            this.pagoReferencia = null;
            await this.cargarReservas();
            await this.actualizarPago();
            mensaje.textContent = `Pago simulado registrado. Comprobante #${resultado.pago.id}. ` +
                `Saldo del alquiler restante: ${this.dinero(resultado.saldo)}.`;
            mensaje.classList.add("exito");
        } catch (error) {
            mensaje.textContent = error.message;
            mensaje.classList.remove("exito");
        } finally {
            boton.disabled = false;
            boton.textContent = "Confirmar pago simulado";
        }
    }

    async procesarClick(evento) {
        const favorito = evento.target.closest("[data-favorito]");
        if (favorito && this.seccion === "favoritos") {
            favorito.disabled = true;
            try {
                await window.api.quitarFavorito(Number(favorito.dataset.favorito));
                await this.cargarFavoritos();
            } catch (error) {
                this.avisar(error.message, true);
                favorito.disabled = false;
            }
            return;
        }
        const pagos = evento.target.closest("[data-pagos]");
        if (pagos && this.seccion === "reservas") {
            await this.abrirPago(Number(pagos.dataset.pagos));
            return;
        }
        const cancelar = evento.target.closest("[data-cancelar]");
        if (!cancelar) return;
        if (!window.confirm("¿Querés cancelar esta reserva? Si hay pagos o el auto ya fue entregado, debe hacerlo el administrador.")) return;
        cancelar.disabled = true;
        try {
            await window.api.cancelarReserva(Number(cancelar.dataset.cancelar));
            this.avisar("Reserva cancelada correctamente.");
            await this.cargarReservas();
        } catch (error) {
            this.avisar(error.message, true);
            cancelar.disabled = false;
        }
    }
}

document.addEventListener("DOMContentLoaded", () => new PaginasCliente().iniciar());
