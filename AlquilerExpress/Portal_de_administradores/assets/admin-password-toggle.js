/* AlquilerExpress - Mostrar u ocultar contraseñas (administración) */
"use strict";

document.querySelectorAll("[data-password-toggle]").forEach((boton) => {
    const input = document.getElementById(boton.getAttribute("aria-controls"));
    if (!input) return;

    boton.addEventListener("click", () => {
        const visible = input.type === "password";
        input.type = visible ? "text" : "password";
        boton.setAttribute("aria-pressed", String(visible));
        boton.setAttribute("aria-label", visible ? "Ocultar contraseña" : "Mostrar contraseña");
    });
});
