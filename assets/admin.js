/* Modus Notice Bar: settings page */
(function ($) {
    'use strict';

    var rows = document.getElementById('mnb-admin-rows');
    var template = document.getElementById('mnb-admin-template');
    var add = document.getElementById('mnb-admin-add');

    if (!rows || !template || !add) {
        return;
    }

    /* Field names carry the row's position, so renumber after every change.
       The order of the rows is the order the messages are shown in. */
    function renumber() {
        Array.prototype.forEach.call(rows.children, function (row, index) {
            Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (field) {
                field.name = field.name.replace(/\[messages\]\[[^\]]*\]/, '[messages][' + index + ']');
            });
        });
    }

    add.addEventListener('click', function () {
        var holder = document.createElement('tbody');
        holder.innerHTML = template.innerHTML;
        var row = holder.firstElementChild;
        rows.appendChild(row);
        renumber();
        row.querySelector('textarea').focus();
    });

    rows.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) {
            return;
        }
        var row = button.closest('tr');

        if (button.classList.contains('mnb-admin-remove')) {
            if (rows.children.length > 1) {
                rows.removeChild(row);
            } else {
                // Keep one row on screen; empty rows are dropped when saving.
                Array.prototype.forEach.call(row.querySelectorAll('textarea, input'), function (field) {
                    if (field.type === 'checkbox') {
                        field.checked = false;
                    } else {
                        field.value = '';
                    }
                });
            }
        } else if (button.classList.contains('mnb-admin-up') && row.previousElementSibling) {
            rows.insertBefore(row, row.previousElementSibling);
            button.focus();
        } else if (button.classList.contains('mnb-admin-down') && row.nextElementSibling) {
            rows.insertBefore(row.nextElementSibling, row);
            button.focus();
        } else {
            return;
        }
        renumber();
    });

    $(function () {
        $('.mnb-admin-colour').wpColorPicker();
    });
})(jQuery);
