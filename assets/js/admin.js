document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.admin-sidebar');
    const menuButton = document.querySelector('[data-sidebar-toggle]');

    if (menuButton && sidebar) {
        menuButton.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        document.addEventListener('click', function (event) {
            const clickedOutside = !sidebar.contains(event.target) && !menuButton.contains(event.target);
            if (clickedOutside && window.innerWidth <= 1180) sidebar.classList.remove('open');
        });
    }

    document.querySelectorAll('[data-dropdown]').forEach(function (button) {
        button.addEventListener('click', function () {
            const target = document.querySelector(button.dataset.dropdown);
            if (target) target.classList.toggle('show');
        });
    });

    document.querySelectorAll('[data-modal-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            const target = document.querySelector(button.dataset.modalOpen);
            if (target) target.classList.add('show');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            button.closest('.modal-backdrop')?.classList.remove('show');
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) modal.classList.remove('show');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.show').forEach(function (modal) {
                modal.classList.remove('show');
            });
        }
    });

    document.querySelectorAll('.switch').forEach(function (toggle) {
        toggle.setAttribute('role', 'switch');
        toggle.setAttribute('aria-checked', toggle.classList.contains('on') ? 'true' : 'false');
        toggle.tabIndex = 0;

        const flip = function () {
            toggle.classList.toggle('on');
            toggle.setAttribute('aria-checked', toggle.classList.contains('on') ? 'true' : 'false');
        };

        toggle.addEventListener('click', flip);
        toggle.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                flip();
            }
        });
    });

    document.querySelectorAll('.thumb').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            document.querySelectorAll('.thumb').forEach(function (item) {
                item.classList.remove('active');
            });
            thumb.classList.add('active');
        });
    });

    document.querySelectorAll('[data-preview-src]').forEach(function (button) {
        button.addEventListener('click', function () {
            const preview = document.querySelector('[data-document-preview]');
            if (!preview) return;

            const src = button.dataset.previewSrc;
            const type = (button.dataset.previewType || '').toLowerCase();
            if (type === 'pdf') {
                preview.innerHTML = '<iframe src="' + src + '"></iframe>';
            } else {
                preview.innerHTML = '<img src="' + src + '" alt="Preview dokumen">';
            }
        });
    });
});
