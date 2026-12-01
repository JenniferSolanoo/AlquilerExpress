
/* ALQUILEREXPRESS - FOTO DE PERFIL GUARDADA EN BACKEND */

document.addEventListener("DOMContentLoaded", () => {
  const avatar = document.getElementById("avatarIniciales");
  const boton = document.getElementById("cambiarFoto");
  const selector = document.getElementById("fotoPerfil");

  const claveSesion = "alquilerexpress_sesion";

  if (!avatar || !boton || !selector) {
    console.error("Faltan elementos para cambiar la foto.");
    return;
  }

  function obtenerSesion() {
    try {
      return JSON.parse(localStorage.getItem(claveSesion) || "null");
    } catch (error) {
      console.warn("No se pudo leer la sesión.", error);
      return null;
    }
  }

  function limpiarFoto() {
    avatar.style.backgroundImage = "";
    avatar.classList.remove("con-foto");
  }

  function mostrarFoto(foto) {
    if (!foto) {
      limpiarFoto();
      return;
    }
    avatar.style.backgroundImage = `url("${foto}")`;
    avatar.classList.add("con-foto");
  }

  const sesionActual = obtenerSesion();
  mostrarFoto(sesionActual?.datos?.foto_perfil || null);

  boton.addEventListener("click", () => {
    selector.click();
  });

  selector.addEventListener("change", () => {
    const archivo = selector.files[0];
    if (!archivo) return;

    const sesion = obtenerSesion();
    const tipo = sesion?.tipo;
    const usuarioId = sesion?.datos?.id;

    if (!tipo || !usuarioId || !window.api?.actualizarFotoPerfil) {
      alert("Debes iniciar sesión para guardar tu foto de perfil.");
      selector.value = "";
      return;
    }

    const formatosPermitidos = ["image/jpeg", "image/png", "image/webp"];
    if (!formatosPermitidos.includes(archivo.type)) {
      alert("Selecciona una imagen JPG, PNG o WEBP.");
      selector.value = "";
      return;
    }

    if (archivo.size > 5 * 1024 * 1024) {
      alert("La imagen no puede superar los 5 MB.");
      selector.value = "";
      return;
    }

    const lector = new FileReader();

    lector.onload = () => {
      const imagen = new Image();

      imagen.onload = async () => {
        const canvas = document.createElement("canvas");
        canvas.width = 300;
        canvas.height = 300;

        const contexto = canvas.getContext("2d");
        if (!contexto) {
          alert("No se pudo procesar la fotografía.");
          return;
        }

        const lado = Math.min(imagen.width, imagen.height);
        const origenX = (imagen.width - lado) / 2;
        const origenY = (imagen.height - lado) / 2;

        contexto.drawImage(imagen, origenX, origenY, lado, lado, 0, 0, 300, 300);

        const fotoFinal = canvas.toDataURL("image/jpeg", 0.8);
        mostrarFoto(fotoFinal);

        try {
          const respuesta = await window.api.actualizarFotoPerfil(tipo, usuarioId, fotoFinal);
          sesion.datos = {
            ...sesion.datos,
            foto_perfil: respuesta?.foto_perfil ?? fotoFinal
          };
          localStorage.setItem(claveSesion, JSON.stringify(sesion));
        } catch (error) {
          alert(error.message || "No se pudo guardar la foto en el servidor.");
        }

        selector.value = "";
      };

      imagen.onerror = () => {
        alert("No se pudo abrir la imagen.");
      };

      imagen.src = lector.result;
    };

    lector.onerror = () => {
      alert("No se pudo leer la fotografía.");
    };

    lector.readAsDataURL(archivo);
  });
});