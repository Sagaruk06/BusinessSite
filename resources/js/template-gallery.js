export function mountTemplateGallery(gallery) {
    const cards = [...gallery.querySelectorAll('[data-template-grid] [data-template-card]')];
    const dialog = gallery.querySelector('[data-template-dialog]');
    const previewTitle = gallery.querySelector('[data-dialog-title]');
    const previewCategory = gallery.querySelector('[data-dialog-category]');
    const previewDescription = gallery.querySelector('[data-dialog-description]');
    const previewArt = gallery.querySelector('[data-dialog-art]');
    const useLink = gallery.querySelector('[data-dialog-use]');

    gallery.querySelectorAll('[data-template-filter]').forEach((filter) => {
        filter.addEventListener('click', () => {
            const selectedGroup = filter.dataset.templateFilter;

            gallery.querySelectorAll('[data-template-filter]').forEach((button) => {
                button.setAttribute('aria-pressed', String(button === filter));
            });

            cards.forEach((card) => {
                card.hidden = selectedGroup !== 'all' && card.dataset.templateGroup !== selectedGroup;
            });
        });
    });

    gallery.querySelectorAll('[data-template-preview]').forEach((button) => {
        button.addEventListener('click', () => {
            const card = button.closest('[data-template-card]');
            const art = card?.querySelector('.home-template-card__art');
            if (!card || !art || !dialog || typeof dialog.showModal !== 'function') {
                return;
            }

            previewTitle.textContent = button.dataset.templateName;
            previewCategory.textContent = button.dataset.templateCategory;
            previewDescription.textContent = button.dataset.templateDescription;
            useLink.href = card.querySelector('.home-template-card__use').href;
            previewArt.replaceChildren(art.cloneNode(true));
            dialog.showModal();
        });
    });

    gallery.querySelectorAll('[data-template-close]').forEach((button) => {
        button.addEventListener('click', () => dialog?.close());
    });

    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
}
