// AlquilerExpress | vehiculos
// Versión: 1.0.0.0
// Autor: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Vista previa de fotografías en el formulario de vehículos.

// Vista previa local: el archivo se sube al guardar el formulario en PHP.
(() => {
  'use strict';
  document.querySelectorAll('[data-photo-upload]').forEach((zona) => {
    const input = zona.querySelector('[data-photo-input]');
    const preview = zona.querySelector('[data-photo-preview]');
    const vacio = zona.querySelector('[data-photo-empty]');
    const nombre = zona.querySelector('[data-photo-name]');
    const quitar = zona.querySelector('[data-remove-photo]');
    if (!input || !preview || !vacio || !nombre) return;

    const fotoAnterior = preview.hidden ? '' : preview.getAttribute('src');
    let temporal = null;

    function actualizarVista(src) {
      if (src) {
        preview.src = src;
        preview.hidden = false;
        vacio.hidden = true;
      } else {
        preview.hidden = true;
        vacio.hidden = false;
        preview.removeAttribute('src');
      }
    }

    input.addEventListener('change', () => {
      const archivo = input.files?.[0];
      if (temporal) URL.revokeObjectURL(temporal);
      temporal = null;
      if (!archivo) {
        nombre.textContent = 'Ningún archivo seleccionado';
        actualizarVista(fotoAnterior && !quitar?.checked ? fotoAnterior : '');
        return;
      }
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(archivo.type) || archivo.size > 5 * 1024 * 1024) {
        window.alert('Seleccioná una fotografía JPG, PNG o WEBP de máximo 5 MB.');
        input.value = '';
        nombre.textContent = 'Archivo no válido';
        actualizarVista(fotoAnterior || '');
        return;
      }
      temporal = URL.createObjectURL(archivo);
      actualizarVista(temporal);
      nombre.textContent = archivo.name;
      if (quitar) quitar.checked = false;
    });
    if (quitar) {
      quitar.addEventListener('change', () => {
        if (quitar.checked) {
          input.value = '';
          if (temporal) URL.revokeObjectURL(temporal);
          temporal = null;
          nombre.textContent = 'Se quitará al guardar';
          actualizarVista('');
        } else {
          nombre.textContent = 'Fotografía actual conservada';
          actualizarVista(fotoAnterior || '');
        }
      });
    }
    window.addEventListener('pagehide', () => { if (temporal) URL.revokeObjectURL(temporal); }, {once:true});
  });
})();

// Menús dependientes para evitar modelos incompatibles con la marca.
(() => {
  'use strict';
  let modelos = {};
  try { modelos = JSON.parse(document.getElementById('flota-modelos-json')?.textContent || '{}'); }
  catch { modelos = {}; }
  document.querySelectorAll('.flota-form').forEach((form) => {
    const marca = form.querySelector('select[name="marca"]');
    const modelo = form.querySelector('select[name="modelo"]');
    if (!marca || !modelo) return;
    let inicial = modelo.dataset.initialModel || '';
    function actualizarModelo(preservar) {
      const actual = preservar ? (modelo.value || inicial) : '';
      const opciones = [...(modelos[marca.value] || [])];
      // Nunca perder modelos antiguos importados o registrados antes del cambio.
      if (actual && !opciones.includes(actual)) opciones.unshift(actual);
      modelo.replaceChildren();
      const placeholder = new Option(marca.value ? 'Seleccioná un modelo' : 'Primero seleccioná una marca', '');
      placeholder.disabled = true;
      modelo.add(placeholder);
      opciones.forEach((nombre) => modelo.add(new Option(nombre, nombre)));
      modelo.value = actual && opciones.includes(actual) ? actual : '';
      if (!modelo.value) modelo.selectedIndex = 0;
      inicial = '';
    }
    marca.addEventListener('change', () => actualizarModelo(false));
    actualizarModelo(true);
  });
})();


// Mostrar compra únicamente si se registra la adquisición del vehículo nuevo.
(() => {
  'use strict';
  document.querySelectorAll('[data-purchase-toggle]').forEach((toggle) => {
    const form = toggle.closest('form');
    const container = form?.querySelector('[data-purchase-fields]');
    if (!container) return;
    function actualizar() {
      container.hidden = !toggle.checked;
      container.querySelectorAll('input,select').forEach((control) => {
        control.disabled = !toggle.checked;
      });
    }
    toggle.addEventListener('change', actualizar);
    actualizar();
  });
})();
