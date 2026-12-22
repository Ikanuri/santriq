// Perilaku sidebar dan ikon SantriQ.
(function () {
    'use strict';

    var body = document.body;

    eva.replace();

    if (document.getElementById('side-menu')) {
        new MetisMenu('#side-menu');
    }

    // Layar menengah: sidebar diciutkan sejak awal.
    if (window.innerWidth >= 1024 && window.innerWidth <= 1366) {
        body.setAttribute('data-sidebar-size', 'sm');
    }

    document.querySelectorAll('.vertical-menu-btn').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            body.classList.toggle('sidebar-enable');
            if (window.innerWidth >= 992) {
                body.setAttribute('data-sidebar-size', body.getAttribute('data-sidebar-size') === 'sm' ? 'lg' : 'sm');
            }
        });
    });

    // Tandai menu halaman yang sedang dibuka.
    var pageUrl = window.location.href.split(/[?#]/)[0];
    document.querySelectorAll('#sidebar-menu a').forEach(function (link) {
        if (link.href === pageUrl) {
            link.classList.add('active');
            link.parentElement.classList.add('mm-active');
        }
    });
})();
