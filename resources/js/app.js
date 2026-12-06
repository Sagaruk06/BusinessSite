

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

if (document.querySelector('[data-upload-form]')) {
    import('./business-uploads.js');
}

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const input = document.getElementById(toggle.dataset.passwordToggle);

    if (!input) {
        return;
    }

    toggle.addEventListener('click', () => {
        const isVisible = input.type === 'text';

        input.type = isVisible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!isVisible));
        toggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
    });
});

const authScene = document.querySelector('[data-auth-scene]');

if (authScene) {
    import('./auth-scene.js').then(({ mountAuthScene }) => {
        const dispose = mountAuthScene(authScene);
        window.addEventListener('pagehide', dispose, { once: true });
    });
}

const homepageScene = document.querySelector('[data-home-scene]');

if (homepageScene) {
    import('./homepage-scene.js')
        .then(({ mountHomepageScene }) => {
            const dispose = mountHomepageScene(homepageScene);
            window.addEventListener('pagehide', dispose, { once: true });
        })
        .catch((error) => {
            console.error('BusinessSite 3D homepage scene failed to load.', error);
            homepageScene.dataset.sceneFallback = 'true';
        });
}

const templateGallery = document.querySelector('[data-template-gallery]');

if (templateGallery) {
    import('./template-gallery.js').then(({ mountTemplateGallery }) => {
        mountTemplateGallery(templateGallery);
    });
}
