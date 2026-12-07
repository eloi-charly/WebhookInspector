/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import './styles/app.css';

document.addEventListener('click', async (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const button = event.target.closest('[data-copy-target]');

    if (!button) {
        return;
    }

    const target = document.querySelector(button.dataset.copyTarget);

    if (!target) {
        return;
    }

    try {
        await navigator.clipboard.writeText(target.textContent.trim());
        button.textContent = 'Copié !';

        const status = document.querySelector('[data-copy-status]');

        if (status) {
            status.textContent = 'URL copiée dans le presse-papiers.';
        }

        window.setTimeout(() => {
            button.textContent = 'Copier';

            if (status) {
                status.textContent = '';
            }
        }, 2000);
    } catch {
        // The browser can deny clipboard access.
    }
});
