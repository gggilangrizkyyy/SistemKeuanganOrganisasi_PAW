/**
 * Kas HIMATIF — perilaku UI kecil (design.md §4.5)
 * Penghitung karakter langsung untuk alasan wajib (modal maupun form).
 */
(function () {
    'use strict';

    function setupReasonScope(scope) {
        var input = scope.querySelector('[data-reason-input]');
        var counter = scope.querySelector('[data-reason-counter]');
        var submit = scope.querySelector('[data-reason-submit]');
        var minimum = parseInt(scope.getAttribute('data-min-length'), 10) || 0;

        if (!input || !counter) {
            return;
        }

        function update() {
            var length = input.value.trim().length;

            counter.textContent = length + ' / ' + minimum + ' karakter minimal';

            if (submit) {
                submit.disabled = length < minimum;
            }
        }

        input.addEventListener('input', update);
        update();

        if (scope.classList.contains('modal')) {
            scope.addEventListener('shown.bs.modal', function () {
                input.focus();
                update();
            });
        }
    }

    document
        .querySelectorAll('[data-reason-modal], [data-reason-form]')
        .forEach(setupReasonScope);

    // Konfirmasi sederhana untuk aksi yang tidak memerlukan alasan tertulis.
    document.addEventListener('submit', function (event) {
        var message = event.target.getAttribute('data-confirm');

        if (message && ! window.confirm(message)) {
            event.preventDefault();
        }
    });
})();
