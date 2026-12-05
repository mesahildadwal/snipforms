document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('.snipforms-form');
    if (!forms.length) return;

    forms.forEach(form => {
        const responseBox = form.querySelector('.snipforms-response');
        const submitBtn = form.querySelector('.snipforms-submit-btn');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            responseBox.className = 'snipforms-response';
            responseBox.textContent = '';
            submitBtn.disabled = true;
            btnText.style.display = 'none';
            btnSpinner.style.display = 'inline-block';

            const formData = new FormData(form);
            formData.append('action', 'snipforms_submit');

            fetch(snipformsData.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                submitBtn.disabled = false;
                btnText.style.display = 'inline-block';
                btnSpinner.style.display = 'none';

                if (result.success) {
                    responseBox.classList.add('snipforms-success');
                    responseBox.textContent = result.data.message;
                    form.reset();
                } else {
                    responseBox.classList.add('snipforms-error');
                    responseBox.textContent = result.data.message || 'An error occurred.';
                }
            })
            .catch(error => {
                submitBtn.disabled = false;
                btnText.style.display = 'inline-block';
                btnSpinner.style.display = 'none';
                responseBox.classList.add('snipforms-error');
                responseBox.textContent = 'Connection error. Please try again.';
            });
        });
    });
});