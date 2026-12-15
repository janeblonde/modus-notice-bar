/* Modus Notice Bar: settings page */
(function ($) {
    'use strict';

    var rows = document.getElementById('mnb-admin-rows');
    var template = document.getElementById('mnb-admin-template');
    var add = document.getElementById('mnb-admin-add');
    var strings = window.modusNoticeBarAdmin || {};
    var frame = null;
    var frameTarget = null;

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

    /* Show only the link fields that go with the chosen link type. */
    function syncLinkFields(row) {
        var type = row.querySelector('.mnb-admin-link-type').value;
        row.querySelector('.mnb-admin-row__url').hidden = type === '';
        row.querySelector('.mnb-admin-choose-image').hidden = type !== 'image';
        row.querySelector('.mnb-admin-row__new-tab').hidden = type !== 'url';
    }

    function setupRow(row) {
        syncLinkFields(row);
        $(row).find('.mnb-admin-colour').wpColorPicker();
    }

    function chooseImage(row) {
        if (!window.wp || !wp.media) {
            return;
        }
        frameTarget = row.querySelector('.mnb-admin-url');
        if (!frame) {
            frame = wp.media({
                title: strings.mediaTitle || 'Choose image',
                button: { text: strings.mediaButton || 'Use this image' },
                library: { type: 'image' },
                multiple: false
            });
            frame.on('select', function () {
                var image = frame.state().get('selection').first();
                if (image && frameTarget) {
                    frameTarget.value = image.get('url');
                }
            });
        }
        frame.open();
    }

    add.addEventListener('click', function () {
        var holder = document.createElement('tbody');
        holder.innerHTML = template.innerHTML;
        var row = holder.firstElementChild;
        rows.appendChild(row);
        renumber();
        setupRow(row);
        row.querySelector('textarea').focus();
    });

    rows.addEventListener('change', function (event) {
        if (event.target.classList.contains('mnb-admin-link-type')) {
            syncLinkFields(event.target.closest('tr'));
        }
    });

    rows.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) {
            return;
        }
        var row = button.closest('tr');

        if (button.classList.contains('mnb-admin-choose-image')) {
            chooseImage(row);
            return;
        }

        if (button.classList.contains('mnb-admin-remove')) {
            if (rows.children.length > 1) {
                rows.removeChild(row);
            } else {
                // Keep one row on screen; empty rows are dropped when saving.
                Array.prototype.forEach.call(row.querySelectorAll('textarea, input, select'), function (field) {
                    if (field.type === 'checkbox') {
                        field.checked = false;
                    } else if (field.classList.contains('mnb-admin-colour')) {
                        $(field).val('').trigger('change');
                        $(field).closest('.wp-picker-container').find('.wp-color-result').css('background-color', '');
                    } else {
                        field.value = '';
                    }
                });
                syncLinkFields(row);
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
        Array.prototype.forEach.call(rows.children, setupRow);
        $('.mnb-admin-colours .mnb-admin-colour').wpColorPicker();
    });
})(jQuery);
