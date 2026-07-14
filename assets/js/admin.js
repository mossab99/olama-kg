(function () {
    'use strict';

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-auto-submit]')) {
            event.target.form.submit();
        }
    });

    document.addEventListener('click', function (event) {
        var applyButton = event.target.closest('[data-apply]');
        if (applyButton) {
            var field = applyButton.getAttribute('data-apply');
            var sourceId = field === 'custom_fees' ? 'kg-default-custom-fees' : 'kg-default-fees';
            var source = document.getElementById(sourceId);
            if (!source) return;
            document.querySelectorAll('[data-field="' + field + '"]').forEach(function (input) {
                if (!input.value || input.value === '0' || input.value === '0.00') input.value = source.value;
            });
            return;
        }

        var toggleButton = event.target.closest('[data-toggle]');
        if (toggleButton) {
            var checkboxes = Array.prototype.slice.call(document.querySelectorAll('input[type="checkbox"][data-field="' + toggleButton.getAttribute('data-toggle') + '"]'));
            if (!checkboxes.length) return;
            var next = !checkboxes[0].checked;
            checkboxes.forEach(function (checkbox) { checkbox.checked = next; });
        }
    });
}());
