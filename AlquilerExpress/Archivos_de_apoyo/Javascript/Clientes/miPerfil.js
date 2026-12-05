// AlquilerExpress | miPerfil
// Versión: 1.0.0.0
// Documentación y revisión: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Consulta, edición y presentación de datos del cliente.
//Christopher Escoto Calix  20231003108


/* ALQUILEREXPRESS - MI PERFIL */

document.addEventListener("DOMContentLoaded", () => {

    const claveSesion = "alquilerexpress_sesion";

    const nombresCampos = [
        "nombre",
        "apellido",
        "correo",
        "telefono",
        "pais"
    ];

    const campos = nombresCampos.map(nombre =>
        document.getElementById(nombre)
    );

    const formulario = document.getElementById("formularioPerfil");
    const editar = document.getElementById("editarDatos");
    const cancelar = document.getElementById("cancelarDatos");
    const acciones = document.getElementById("accionesFormulario");
    const notificacion = document.getElementById("notificacion");

    const nombreVisible = document.getElementById("nombreVisible");
    const correoVisible = document.getElementById("correoVisible");
    const avatar = document.getElementById("avatarIniciales");

    if (
        !formulario || !editar || !cancelar ||
        !acciones || !notificacion ||
        !nombreVisible || !correoVisible ||
        !avatar || campos.some(campo => !campo)
    ) {
        return;
    }

    let temporizador;
// Recupera la sesión antes de consultar los datos del perfil.

    let sesion = null;

    try {
        sesion = JSON.parse(
            localStorage.getItem(claveSesion) || "null"
        );
    } catch (error) {
    }

    let datos = {
        nombre: "",
        apellido: "",
        correo: "",
        telefono: "",
        pais: "Honduras"
    };

    // Cargar los datos del cliente autenticado
    function cargarDatos(cliente) {
        nombresCampos.forEach(nombre => {
            if (cliente[nombre] != null) {
                datos[nombre] = String(cliente[nombre]);
            }
        });
    }

    if (sesion && sesion.tipo === "cliente" && sesion.datos) {
        cargarDatos(sesion.datos);
    }

    // Mostrar datos en el formulario
    function rellenarFormulario() {
        campos.forEach(campo => {
            campo.value = datos[campo.name] || "";
        });
    }

    // Actualizar nombre, correo e iniciales
    function actualizarPortada() {

        const nombreCompleto = [
            datos.nombre,
            datos.apellido
        ].filter(Boolean).join(" ").trim();

        nombreVisible.textContent = nombreCompleto || "Tu nombre";

        correoVisible.textContent =
            datos.correo || "Agrega tu correo electrónico";

        const iniciales = [
            datos.nombre,
            datos.apellido
        ]
        .filter(parte => parte.trim())
        .map(parte => parte.trim().charAt(0).toUpperCase())
        .join("");

        avatar.textContent = iniciales || "AE";
    }

    // Activar o desactivar edición
    function modoEdicion(estaEditando) {

        campos.forEach(campo => {
            // El país no se puede modificar
            campo.readOnly = campo.name === "pais"
                ? true
                : !estaEditando;
        });

        editar.hidden = estaEditando;
        acciones.hidden = !estaEditando;

        if (estaEditando) {
            document.getElementById("nombre").focus();
        }
    }

    // Mostrar notificaciones
    function mostrarMensaje(mensaje) {

        clearTimeout(temporizador);

        notificacion.textContent = mensaje;
        notificacion.hidden = false;

        temporizador = setTimeout(() => {
            notificacion.hidden = true;
        }, 4000);
    }

    // Botón editar
    editar.addEventListener("click", () => {
        modoEdicion(true);
    });

    // Botón cancelar
    cancelar.addEventListener("click", () => {
        rellenarFormulario();
        modoEdicion(false);
    });

    // Guardar cambios en FastAPI
    formulario.addEventListener("submit", async (evento) => {

        evento.preventDefault();

        if (!formulario.reportValidity()) {
            return;
        }

        if (
            !sesion ||
            sesion.tipo !== "cliente" ||
            !sesion.datos?.id
        ) {
            mostrarMensaje(
                "Debes iniciar sesión para editar tu perfil."
            );
            return;
        }

        const nuevosDatos = {
            nombre: document.getElementById("nombre").value.trim(),
            apellido: document.getElementById("apellido").value.trim(),
            correo: document.getElementById("correo").value.trim(),
            telefono: document.getElementById("telefono").value.trim()
        };

        const botonGuardar = formulario.querySelector(
            'button[type="submit"]'
        );

        // Verificar la contraseña de la cuenta antes de editar datos personales.
        const claveActual = window.prompt("Por seguridad, ingresá tu contraseña actual para guardar los cambios:");
        if (!claveActual) {
            mostrarMensaje("Se canceló la edición. Necesitás tu contraseña para guardar.");
            return;
        }

        botonGuardar.disabled = true;

        try {

            // La contraseña se envía solo a FastAPI, nunca se guarda en localStorage.
            const clienteActualizado = await window.api.actualizarCliente(
                sesion.datos.id,
                { ...nuevosDatos, contrasena_actual: claveActual }
            );

            // Actualizar la sesión del navegador
            sesion.datos = {
                ...sesion.datos,
                ...clienteActualizado
            };

            localStorage.setItem(
                claveSesion,
                JSON.stringify(sesion)
            );

            // Actualizar la información visible
            cargarDatos(sesion.datos);

            rellenarFormulario();
            actualizarPortada();
            modoEdicion(false);

            mostrarMensaje(
                "Los cambios se guardaron correctamente."
            );

        } catch (error) {

            mostrarMensaje(
                "Error al guardar: " + error.message
            );


        } finally {

            botonGuardar.disabled = false;

        }
    });

    // Inicializar perfil
    rellenarFormulario();
    actualizarPortada();
    modoEdicion(false);

    if (window.lucide) {
        window.lucide.createIcons();
    }

});
