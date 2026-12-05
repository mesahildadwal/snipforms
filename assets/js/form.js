(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {

        var forms = document.querySelectorAll('.snipforms-form');

        forms.forEach(function (form) {

            form.addEventListener('submit', function (event) {
                event.preventDefault();

                var button = form.querySelector('.snipforms-submit-btn');
                var responseBox = form.querySelector('.snipforms-response');
                var buttonLabel = form.querySelector('.snipforms-button-label');

                if (!button || !responseBox || button.disabled) {
                    return;
                }

                if (typeof SnipFormsData === 'undefined' || !SnipFormsData.ajaxUrl) {
                    showMessage('Form configuration error. Please refresh the page.', 'error');
                    return;
                }

                var originalText = buttonLabel
                    ? buttonLabel.textContent
                    : button.textContent;

                var formData = new FormData(form);
                formData.append('action', 'snipforms_submit');

                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');

                if (buttonLabel) {
                    buttonLabel.textContent = SnipFormsData.messages.sending;
                } else {
                    button.textContent = SnipFormsData.messages.sending;
                }

                responseBox.className = 'snipforms-response';
                responseBox.textContent = '';

                fetch(SnipFormsData.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Request failed');
                        }

                        return response.json();
                    })
                    .then(function (result) {

                        if (result.success) {
                            showMessage(
                                result.data && result.data.message
                                    ? result.data.message
                                    : 'Your message has been sent successfully.',
                                'success'
                            );

                            form.reset();

                        } else {
                            showMessage(
                                result.data && result.data.message
                                    ? result.data.message
                                    : SnipFormsData.messages.error,
                                'error'
                            );
                        }
                    })
                    .catch(function () {
                        showMessage(
                            'Unable to submit your form. Please try again.',
                            'error'
                        );
                    })
                    .finally(function () {
                        button.disabled = false;
                        button.classList.remove('is-loading');
                        button.removeAttribute('aria-busy');

                        if (buttonLabel) {
                            buttonLabel.textContent = originalText;
                        } else {
                            button.textContent = originalText;
                        }
                    });

                function showMessage(message, type) {
                    responseBox.className = 'snipforms-response snipforms-' + type;
                    responseBox.textContent = message;
                }
            });

        });

    });

})();
