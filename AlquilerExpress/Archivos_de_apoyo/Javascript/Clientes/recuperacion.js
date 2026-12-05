// AlquilerExpress | recuperacion
// Versión: 1.0.0.0
// Autor: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Formularios de solicitud y restablecimiento de contraseña.
//Christopher Escoto Calix  20231003108

document.addEventListener("DOMContentLoaded", () => {
    const solicitar = document.getElementById("formRecuperar");
    const restablecer = document.getElementById("formRestablecer");

    function mostrar(elemento, mensaje, esError = false) {
        elemento.textContent = mensaje;
        elemento.classList.toggle("error", esError);
    }

    if (solicitar) {
        const estado = document.getElementById("mensajeRecuperacion");
        const boton = solicitar.querySelector('button[type="submit"]');
        solicitar.addEventListener("submit", async (evento) => {
            evento.preventDefault();
            if (!solicitar.reportValidity()) return;
            boton.disabled = true;
            mostrar(estado, "Enviando solicitud...");
            try {
                const respuesta = await window.api.solicitarRecuperacion(
                    document.getElementById("correoRecuperacion").value.trim()
                );
                mostrar(estado, respuesta.mensaje);
                solicitar.reset();
            } catch (error) {
                mostrar(estado, error.message || "No se pudo enviar la solicitud.", true);
            } finally {
                boton.disabled = false;
            }
        });
    }

    if (restablecer) {
        const estado = document.getElementById("mensajeRestablecer");
        const boton = restablecer.querySelector('button[type="submit"]');
        const token = new URLSearchParams(window.location.search).get("token") || "";
        if (!token) {
            mostrar(estado, "Este enlace no contiene un código válido. Solicitá uno nuevo.", true);
            boton.disabled = true;
            return;
        }
        restablecer.addEventListener("submit", async (evento) => {
            evento.preventDefault();
            if (!restablecer.reportValidity()) return;
            const nueva = document.getElementById("nuevaContrasena").value;
            const repetir = document.getElementById("repetirContrasena").value;
            if (nueva !== repetir) {
                mostrar(estado, "Las contraseñas no coinciden.", true);
                return;
            }
            boton.disabled = true;
            mostrar(estado, "Actualizando contraseña...");
            try {
                const respuesta = await window.api.restablecerContrasena(token, nueva);
                mostrar(estado, respuesta.mensaje);
                restablecer.reset();
                boton.hidden = true;
                window.history.replaceState({}, "", window.location.pathname);
            } catch (error) {
                mostrar(estado, error.message || "No se pudo actualizar la contraseña.", true);
                boton.disabled = false;
            }
        });
    }
});
