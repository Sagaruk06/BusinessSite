const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

document.querySelectorAll('[data-upload-form]').forEach((form) => {
    const progress = form.querySelector('[data-upload-progress]');
    const bar = form.querySelector('[data-upload-bar]');
    const percent = form.querySelector('[data-upload-percent]');
    const message = form.querySelector('[data-upload-message]');
    const button = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (!form.reportValidity()) {
            return;
        }

        const request = new XMLHttpRequest();
        progress.hidden = false;
        message.textContent = 'Uploading files…';
        button.disabled = true;
        request.open('POST', form.action);
        request.responseType = 'json';
        request.setRequestHeader('Accept', 'application/json');
        if (csrfToken) {
            request.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        }

        request.upload.addEventListener('progress', (progressEvent) => {
            if (!progressEvent.lengthComputable) {
                return;
            }

            const value = Math.round((progressEvent.loaded / progressEvent.total) * 100);
            bar.value = value;
            percent.textContent = `${value}%`;
        });

        request.addEventListener('load', () => {
            const response = request.response ?? {};
            if (request.status >= 200 && request.status < 300 && response.redirect) {
                message.textContent = response.message;
                window.location.assign(response.redirect);
                return;
            }

            const validationErrors = Object.values(response.errors ?? {}).flat();
            message.textContent = validationErrors.join(' ') || response.message || 'Upload failed. Please try again.';
            button.disabled = false;
        });

        request.addEventListener('error', () => {
            message.textContent = 'The upload could not reach the server. Check your connection and retry.';
            button.disabled = false;
        });

        request.addEventListener('abort', () => {
            message.textContent = 'Upload cancelled.';
            button.disabled = false;
        });

        request.send(new FormData(form));
    });
});
