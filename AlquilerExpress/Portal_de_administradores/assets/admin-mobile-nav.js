// AlquilerExpress | admin-mobile-nav
// Versión: 1.0.0.0
// Autor: Ing. Jennifer Amalia Solano Rodriguez
// Cuenta: 20241000883
// Función: Apertura y cierre del menú de navegación móvil.

/* Menú móvil accesible de AlquilerExpress. */
(() => {
  const drawer = document.querySelector('.sidebar');
  const openButton = document.querySelector('[data-admin-menu-open]');
  const closeButton = document.querySelector('[data-admin-menu-close]');
  const backdrop = document.querySelector('[data-admin-menu-backdrop]');
  if (!drawer || !openButton || !closeButton || !backdrop) return;

  const smallScreen = window.matchMedia('(max-width: 800px)');
  let open = false;
  function sync() {
    const active = smallScreen.matches && open;
    drawer.classList.toggle('is-open', active);
    document.body.classList.toggle('mobile-nav-active', active);
    backdrop.hidden = !active;
    openButton.setAttribute('aria-expanded', String(active));
    drawer.inert = smallScreen.matches && !active;
    if (!smallScreen.matches) open = false;
  }
  function show() {
    open = true;
    sync();
    closeButton.focus();
  }
  function hide(returnFocus = false) {
    open = false;
    sync();
    if (returnFocus && smallScreen.matches) openButton.focus();
  }
  openButton.addEventListener('click', show);
  closeButton.addEventListener('click', () => hide(true));
  backdrop.addEventListener('click', () => hide(true));
  document.addEventListener('keydown', event => {
    if (open && event.key === 'Escape') hide(true);
  });
  drawer.querySelectorAll('nav a[href]').forEach(link => {
    link.addEventListener('click', () => hide());
  });
  if (typeof smallScreen.addEventListener === 'function') {
    smallScreen.addEventListener('change', sync);
  } else {
    smallScreen.addListener(sync);
  }
  sync();
})();
