(function ($) {
    'use strict';

    $(function () {

        /* ---------------------------------
         * SORTABLE FORM FIELDS
         * --------------------------------- */

        var $sortable = $('#snipforms-sortable-fields');

        if ($sortable.length && $.fn.sortable) {
            $sortable.sortable({
                handle: '.handle',
                placeholder: 'snipforms-sortable-placeholder',
                forcePlaceholderSize: true,
                tolerance: 'pointer',
                update: function () {
                    $sortable.find('.snipforms-field-item').removeClass('is-dragging');
                },
                start: function (event, ui) {
                    ui.item.addClass('is-dragging');
                },
                stop: function (event, ui) {
                    ui.item.removeClass('is-dragging');
                }
            });
        }

        /* ---------------------------------
         * WORDPRESS COLOR PICKER
         * --------------------------------- */

        if ($.fn.wpColorPicker) {
            $('.snipforms-color-picker').each(function () {
                $(this).wpColorPicker();
            });
        }

        /* ---------------------------------
         * TEST EMAIL
         * --------------------------------- */

        $('#snipforms-test-form').on('submit', function (event) {
            event.preventDefault();

            var $form = $(this);
            var $button = $('#snipforms-test-button');
            var $result = $('#snipforms-test-result');

            if ($button.prop('disabled')) {
                return;
            }

            var originalText = $button.text();

            var formData = new FormData(this);
            formData.append('action', 'snipforms_test_email');

            $button.prop('disabled', true);
            $button.text('Sending...');

            $result
                .removeClass('snipforms-test-success snipforms-test-error')
                .text('');

            fetch(ajaxurl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (response) {
                    if (response.success) {
                        $result
                            .addClass('snipforms-test-success')
                            .text(response.data.message || 'Test email sent successfully.');
                    } else {
                        $result
                            .addClass('snipforms-test-error')
                            .text(
                                response.data && response.data.message
                                    ? response.data.message
                                    : 'Email delivery failed.'
                            );
                    }
                })
                .catch(function () {
                    $result
                        .addClass('snipforms-test-error')
                        .text('A network error occurred. Please try again.');
                })
                .finally(function () {
                    $button.prop('disabled', false);
                    $button.text(originalText);
                });
        });

    });

})(jQuery);

