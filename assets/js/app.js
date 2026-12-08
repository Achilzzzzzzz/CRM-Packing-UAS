/**
 * PackCRM Frontend Interactions
 * Anggota 2: UI/UX, CSS, JavaScript, sidebar, dan dashboard
 */

document.addEventListener('DOMContentLoaded', function () {
  const body = document.body;
  const toggleBtn = document.getElementById('sidebarToggleBtn');
  const overlay = document.getElementById('sidebarOverlay');
  const STORAGE_KEY = 'packcrm_sidebar_collapsed';

  // Pulihkan status sidebar pada layar desktop
  if (window.innerWidth >= 992 && localStorage.getItem(STORAGE_KEY) === '1') {
    body.classList.add('sidebar-collapsed');
  }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      if (window.innerWidth < 992) {
        body.classList.toggle('sidebar-mobile-open');
      } else {
        body.classList.toggle('sidebar-collapsed');
        const collapsed = body.classList.contains('sidebar-collapsed') ? '1' : '0';
        localStorage.setItem(STORAGE_KEY, collapsed);
      }
    });
  }

  if (overlay) {
    overlay.addEventListener('click', function () {
      body.classList.remove('sidebar-mobile-open');
    });
  }

  // Tutup sidebar mobile otomatis saat resize ke desktop
  window.addEventListener('resize', function () {
    if (window.innerWidth >= 992) {
      body.classList.remove('sidebar-mobile-open');
    }
  });
});

/**
 * Format angka ke format Rupiah Indonesia di sisi klien
 */
function formatRupiahJS(angka) {
  const num = Number(angka) || 0;
  return 'Rp ' + num.toLocaleString('id-ID');
}
