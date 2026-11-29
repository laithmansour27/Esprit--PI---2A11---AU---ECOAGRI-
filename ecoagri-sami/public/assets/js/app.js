document.querySelector('.menu-toggle')?.addEventListener('click', function () {
  const expanded = this.getAttribute('aria-expanded') === 'true';
  this.setAttribute('aria-expanded', String(!expanded));
  document.getElementById('main-nav').classList.toggle('open', !expanded);
});
document.querySelector('[data-table-search]')?.addEventListener('input', function () {
  const query = this.value.trim().toLocaleLowerCase('fr');
  let visible = 0;
  document.querySelectorAll('tbody tr').forEach(row => {
    row.hidden = !row.textContent.toLocaleLowerCase('fr').includes(query);
    if (!row.hidden) visible++;
  });
  const empty = document.querySelector('[data-no-results]');
  if (empty) empty.hidden = visible > 0;
});
document.addEventListener('submit', function (event) {

    const form = event.target;

    const message = form.dataset.confirm;

    if (message && !confirm(message)) {
        event.preventDefault();
    }

});
// Menu du profil utilisateur
const profileToggle = document.getElementById('profile-toggle');
const profileDropdown = document.getElementById('profile-dropdown');

if (profileToggle && profileDropdown) {

    profileToggle.addEventListener('click', function () {

        const isOpen = this.getAttribute('aria-expanded') === 'true';

        this.setAttribute('aria-expanded', String(!isOpen));
        profileDropdown.hidden = isOpen;

    });

    // Fermer le menu si on clique ailleurs
    document.addEventListener('click', function (event) {

        if (!event.target.closest('.profile-menu')) {
            profileToggle.setAttribute('aria-expanded', 'false');
            profileDropdown.hidden = true;
        }

    });

    // Fermer avec la touche Échap
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            profileToggle.setAttribute('aria-expanded', 'false');
            profileDropdown.hidden = true;
            profileToggle.focus();
        }

    });

}