// Vanilla JS ringan untuk navigasi responsif (tanpa framework berat)
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('mobile-menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu');

    if (toggleBtn && mobileMenu) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = mobileMenu.classList.toggle('hidden');
            toggleBtn.setAttribute('aria-expanded', String(!isHidden));
        });
    }
});
