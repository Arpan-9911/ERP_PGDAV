document.getElementById('menuToggle').addEventListener('click', function () {
  const sidebar = document.getElementById('sidebar');
  sidebar.classList.toggle('translate-left');
  sidebar.classList.toggle('translate-none');
});

const currentPath = window.location.pathname.split("/").pop();
const menuItems = document.querySelectorAll('a[href]');

menuItems.forEach(item => {
  const href = item.getAttribute('href').split("/").pop();
  if (href === currentPath) {
    item.classList.add('active-bg');
  }
});