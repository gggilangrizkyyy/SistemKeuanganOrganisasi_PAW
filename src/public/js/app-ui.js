/**
 * Kas HIMATIF — perilaku UI kecil (design.md §4.5)
 * Penghitung karakter langsung untuk modal alasan wajib.
 */
(function () {
    'use strict';

    function setupReasonModal(modal) {
        var input = modal.querySelector('[data-reason-input]');
        var counter = modal.querySelector('[data-reason-counter]');
        var submit = modal.querySelector('[data-reason-submit]');
        var minimum = parseInt(modal.getAttribute('data-min-length'), 10) || 0;

        if (!input || !counter || !submit) {
            return;
        }

        function update() {
            var length = input.value.trim().length;

            counter.textContent = length + ' / ' + minimum + ' karakter minimal';
            submit.disabled = length < minimum;
        }

        input.addEventListener('input', update);
        update();

        modal.addEventListener('shown.bs.modal', function () {
            input.focus();
            update();
        });
    }

    document.querySelectorAll('[data-reason-modal]').forEach(setupReasonModal);

    // Konfirmasi sederhana untuk aksi yang tidak memerlukan alasan tertulis.
    document.addEventListener('submit', function (event) {
        var message = event.target.getAttribute('data-confirm');

        if (message && ! window.confirm(message)) {
            event.preventDefault();
        }
    });
})();
