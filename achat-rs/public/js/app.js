document.addEventListener('DOMContentLoaded', function () {

    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const overlay = document.getElementById('sidebarOverlay');

    if (!sidebar || !menuToggle || !sidebarClose || !overlay) {
        return;
    }

    // Ouvrir la sidebar
    menuToggle.addEventListener('click', function () {
        sidebar.classList.add('open');
        overlay.classList.add('show');
    });


    // Fermer la sidebar
    function closeSidebar() {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    }


    sidebarClose.addEventListener('click', closeSidebar);

    overlay.addEventListener('click', closeSidebar);


    // Fermer le menu après avoir cliqué sur un lien
    document.querySelectorAll('.menu-item').forEach(function (item) {

        item.addEventListener('click', function () {
            closeSidebar();
        });

    });

});