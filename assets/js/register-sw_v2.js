if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/swp.js').then(reg => {
      reg.addEventListener('updatefound', () => {
        const newWorker = reg.installing;
        newWorker.addEventListener('statechange', () => {
          if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
            // Nueva versión instalada, mostramos el banner
            showUpdateBanner(reg);
          }
        });
      });
    }).catch(error => {
      console.log('Error en el registro del Service Worker:', error);
    });
  });
}

function showUpdateBanner(registration) {
  const banner = document.getElementById('update-banner');
  const updateBtn = document.getElementById('update-btn');

  if (!banner || !updateBtn) return;

  banner.classList.remove('d-none'); // Muestra el banner

  updateBtn.addEventListener('click', () => {
    // Envía un mensaje al SW para que se active
    if (registration.waiting) {
      registration.waiting.postMessage({ type: 'SKIP_WAITING' });
    }
    // Oculta el banner y recarga la página para aplicar la actualización
    banner.classList.add('d-none');
    window.location.reload();
  });
}