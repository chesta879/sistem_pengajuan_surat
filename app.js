document.addEventListener('DOMContentLoaded', () => {
  const button = document.querySelector('.menu-toggle');
  const sidebar = document.querySelector('.sidebar');
  const backdrop = document.querySelector('.sidebar-backdrop');
  const closeMenu = () => {
    sidebar?.classList.remove('is-open');
    backdrop?.classList.remove('is-visible');
    button?.setAttribute('aria-expanded', 'false');
  };
  if (button && sidebar) button.addEventListener('click', () => {
    const isOpen = sidebar.classList.toggle('is-open');
    backdrop?.classList.toggle('is-visible', isOpen);
    button.setAttribute('aria-expanded', String(isOpen));
  });
  backdrop?.addEventListener('click', closeMenu);
  sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeMenu(); });
  document.querySelectorAll('form[enctype="multipart/form-data"] input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (file && file.size > 2 * 1024 * 1024) { input.value = ''; alert('Ukuran berkas maksimal 2 MB.'); }
    });
  });
});
