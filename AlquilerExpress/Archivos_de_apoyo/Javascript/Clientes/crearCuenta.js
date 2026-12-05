// AlquilerExpress | crearCuenta
// Versión: 1.0.0.0
// Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Formulario de registro y validación de los datos del cliente.
//Christopher Escoto Calix  20231003108


document.addEventListener("DOMContentLoaded", function () {

    // ELEMENTOS DEL FORMULARIO

    const formulario = document.getElementById("formRegistro");

    const nacionalidad = document.getElementById("nacionalidad");

    const campoDNI = document.getElementById("campoDNI");
    const camposExtranjero = document.getElementById("camposExtranjero");

    const dni = document.getElementById("dni");
    const pasaporte = document.getElementById("pasaporte");
    const pais = document.getElementById("pais");

    const licencia = document.getElementById("licencia");
    const mensaje = document.getElementById("mensajeRegistro");


    // CAMBIAR CAMPOS SEGUN NACIONALIDAD

    nacionalidad.addEventListener("change", function () {

        if (nacionalidad.value === "hondurena") {

            // MOSTRAR DNI
            campoDNI.hidden = false;
            dni.disabled = false;
            dni.required = true;

            // OCULTAR PASAPORTE Y PAIS
            camposExtranjero.hidden = true;

            pasaporte.disabled = true;
            pasaporte.required = false;

            pais.disabled = true;
            pais.required = false;

            // LIMPIAR CAMPOS
            pasaporte.value = "";
            pais.value = "";

        } else if (nacionalidad.value === "extranjera") {

            // OCULTAR DNI
            campoDNI.hidden = true;
            dni.disabled = true;
            dni.required = false;

            // MOSTRAR PASAPORTE Y PAIS
            camposExtranjero.hidden = false;

            pasaporte.disabled = false;
            pasaporte.required = true;

            pais.disabled = false;
            pais.required = true;

            // LIMPIAR DNI
            dni.value = "";

        }

        mensaje.textContent = "";

    });


    // VALIDAR Y REGISTRAR CLIENTE

    formulario.addEventListener("submit", async function (event) {

        event.preventDefault();

        mensaje.textContent = "";

        // VALIDAR CAMPOS OBLIGATORIOS
        if (!formulario.checkValidity()) {
            formulario.reportValidity();
            return;
        }

        // VALIDAR DNI HONDUREÑO
        if (nacionalidad.value === "hondurena") {

            if (!/^[0-9]{13}$/.test(dni.value)) {

                mensaje.textContent =
                    "El DNI debe contener exactamente 13 dígitos.";

                dni.focus();
                return;
            }
        }

        // VALIDAR DATOS DE EXTRANJEROS
        if (nacionalidad.value === "extranjera") {

            if (pasaporte.value.trim() === "") {

                mensaje.textContent =
                    "Ingrese su número de pasaporte.";

                pasaporte.focus();
                return;
            }

            if (pais.value === "") {

                mensaje.textContent =
                    "Seleccione el país de emisión.";

                pais.focus();
                return;
            }
        }

        // VALIDAR LICENCIA DE CONDUCIR
        if (licencia.value.trim() === "") {

            mensaje.textContent =
                "Ingrese su número de licencia de conducir.";

            licencia.focus();
            return;
        }


        // PREPARAR DATOS DEL CLIENTE

        const datosCliente = {

            nombre: document.getElementById("nombre").value.trim(),

            apellido: document.getElementById("apellido").value.trim(),

            sexo: document.getElementById("sexo").value,

            nacionalidad: nacionalidad.value,

            dni: nacionalidad.value === "hondurena"
                ? dni.value.trim()
                : null,

            pasaporte: nacionalidad.value === "extranjera"
                ? pasaporte.value.trim()
                : null,

            pais: nacionalidad.value === "hondurena"
                ? "Honduras"
                : pais.value,

            licencia: licencia.value.trim(),

            telefono: document.getElementById("telefono").value.trim(),

            correo: document.getElementById("correo").value.trim(),

            contrasena: document.getElementById("contrasena").value,

            aceptarTerminos: document.getElementById("aceptarTerminos").checked

        };


        // ENVIAR DATOS A FASTAPI

        const botonEnviar = formulario.querySelector('button[type="submit"]');

        botonEnviar.disabled = true;

        mensaje.textContent = "Registrando cuenta...";

        try {

            
            await window.api.registrarCliente(datosCliente);

            // Redirigir al inicio de sesión cuando el registro sea exitoso
            window.location.href = "inicio.html";


            formulario.reset();

            campoDNI.hidden = true;
            camposExtranjero.hidden = true;

            dni.disabled = true;
            pasaporte.disabled = true;
            pais.disabled = true;

        } catch (error) {

            mensaje.textContent =
                "No se pudo crear la cuenta: " + error.message;

        } finally {

            botonEnviar.disabled = false;

        }

    });

});
