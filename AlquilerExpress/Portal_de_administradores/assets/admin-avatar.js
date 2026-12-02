// AlquilerExpress | admin-avatar
// Versión: 1.0.0.0
// Autor: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Edición de la imagen de perfil del administrador.

document.addEventListener('DOMContentLoaded', () => {
  const editor = document.getElementById('avatar-dialog');
  const openButton = document.getElementById('editar-foto');
  const closeButton = editor?.querySelector('[data-avatar-close]');
  const form = document.getElementById('form-foto');
  const input = document.getElementById('foto_perfil');
  const saveButton = document.getElementById('boton-guardar-foto');
  const filename = document.getElementById('avatar-file-name');
  const error = document.getElementById('avatar-error');
  const preview = document.getElementById('avatar-previa-imagen');
  const initial = document.getElementById('avatar-previa-inicial');
  if (!editor || !openButton || !form || !input || !saveButton || !preview || !initial) return;

  const originalSrc = preview.getAttribute('src') || '';
  const hadPhoto = !preview.hidden;
  let previewUrl = null;

  const clearPreview = () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    form.reset();
    saveButton.disabled = true;
    saveButton.textContent = 'Guardar foto';
    filename.textContent = 'Ningún archivo seleccionado';
    error.hidden = true;
    error.textContent = '';
    preview.hidden = !hadPhoto;
    preview.setAttribute('src', originalSrc);
    initial.hidden = hadPhoto;
  };

  openButton.addEventListener('click', () => editor.showModal());
  closeButton?.addEventListener('click', () => editor.close());
  editor.addEventListener('click', (event) => { if (event.target === editor) editor.close(); });
  editor.addEventListener('close', clearPreview);

  input.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    saveButton.disabled = true;
    error.hidden = true;
    error.textContent = '';
    const file = input.files?.[0];
    if (!file) { filename.textContent = 'Ningún archivo seleccionado'; return; }
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size < 1 || file.size > 3 * 1024 * 1024) {
      error.textContent = 'Seleccioná una foto JPG, PNG o WebP de hasta 3 MB.';
      error.hidden = false;
      filename.textContent = 'Archivo no válido';
      input.value = '';
      return;
    }
    filename.textContent = file.name;
    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
    preview.hidden = false;
    initial.hidden = true;
    saveButton.disabled = false;
  });

  form.addEventListener('submit', (event) => {
    if (!input.files?.length) { event.preventDefault(); return; }
    saveButton.disabled = true;
    saveButton.textContent = 'Guardando…';
  });

  window.addEventListener('pagehide', () => { if (previewUrl) URL.revokeObjectURL(previewUrl); });
});
