const navToggle = document.querySelector('.nav-toggle');
const sidebar = document.getElementById('app-sidebar');
const profileToggle = document.querySelector('.user-pill');
const profileMenu = document.getElementById('profile-menu');

function setNav(open) {
  sidebar.toggleAttribute('data-open', open);
  navToggle.setAttribute('aria-expanded', String(open));
}

function setProfile(open) {
  profileMenu.hidden = !open;
  profileToggle.setAttribute('aria-expanded', String(open));
}

navToggle?.addEventListener('click', () => {
  const open = !sidebar.hasAttribute('data-open');
  setNav(open);
  if (open) sidebar.querySelector('nav a')?.focus();
});

profileToggle?.addEventListener('click', () => setProfile(profileMenu.hidden));

document.addEventListener('click', (event) => {
  if (profileMenu && !profileMenu.contains(event.target) && !profileToggle.contains(event.target)) {
    setProfile(false);
  }
  if (sidebar && !sidebar.contains(event.target) && !navToggle.contains(event.target)) {
    setNav(false);
  }
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  if (profileMenu && !profileMenu.hidden) {
    setProfile(false);
    profileToggle.focus();
  } else if (sidebar?.hasAttribute('data-open')) {
    setNav(false);
    navToggle.focus();
  }
});

window.matchMedia('(max-width: 800px)').addEventListener('change', () => {
  if (sidebar) setNav(false);
});
