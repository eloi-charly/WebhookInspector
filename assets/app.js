/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import './styles/app.css';
import './styles/home.css';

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

    const originalLabel = button.dataset.copyOriginal ?? button.textContent;

    try {
        await navigator.clipboard.writeText(target.textContent);
        button.dataset.copyOriginal = originalLabel;
        button.textContent = 'Copié !';

        const status = document.querySelector('[data-copy-status]');

        if (status) {
            status.textContent = button.dataset.copyStatusMessage ?? 'Contenu copié dans le presse-papiers.';
        }

        window.setTimeout(() => {
            button.textContent = originalLabel;

            if (status) {
                status.textContent = '';
            }
        }, 2000);
    } catch {
        // The browser can deny clipboard access.
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
        return;
    }

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

const bulkForm = document.querySelector('[data-bulk-form]');

if (bulkForm instanceof HTMLFormElement) {
    const checkboxes = bulkForm.querySelectorAll('.request-select');
    const selectAll = bulkForm.querySelector('[data-select-all]');
    const bulkBar = bulkForm.querySelector('[data-bulk-bar]');
    const bulkCount = bulkForm.querySelector('[data-bulk-count]');

    const updateBulkSelection = () => {
        let selectedCount = 0;

        for (let index = 0; index < checkboxes.length; index += 1) {
            if (checkboxes[index].checked) {
                selectedCount += 1;
            }
        }

        if (bulkBar) {
            bulkBar.hidden = 0 === selectedCount;
        }

        if (bulkCount) {
            bulkCount.textContent = `${selectedCount} requête${selectedCount > 1 ? 's' : ''} sélectionnée${selectedCount > 1 ? 's' : ''}`;
        }

        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
            selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
        }
    };

    for (let index = 0; index < checkboxes.length; index += 1) {
        checkboxes[index].addEventListener('change', updateBulkSelection);
    }

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            for (let index = 0; index < checkboxes.length; index += 1) {
                checkboxes[index].checked = selectAll.checked;
            }
            updateBulkSelection();
        });
    }

    updateBulkSelection();
}

const deleteDialog = document.querySelector('#delete-request-dialog');

if (deleteDialog && 'showModal' in deleteDialog) {
    const deleteForm = deleteDialog.querySelector('[data-delete-form]');
    const deleteToken = deleteDialog.querySelector('[data-delete-token]');
    const deleteLabel = deleteDialog.querySelector('[data-delete-label]');
    const deleteMeta = deleteDialog.querySelector('[data-delete-meta]');

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const trigger = event.target.closest('[data-delete-request]');

        if (trigger) {
            if (!(deleteForm instanceof HTMLFormElement) || !(deleteToken instanceof HTMLInputElement)) {
                return;
            }

            deleteForm.action = trigger.dataset.requestAction ?? deleteForm.action;
            deleteToken.value = trigger.dataset.requestToken ?? '';

            if (deleteLabel) {
                deleteLabel.textContent = trigger.dataset.requestLabel ?? '';
            }

            if (deleteMeta) {
                deleteMeta.textContent = trigger.dataset.requestMeta ?? '';
            }

            deleteDialog.showModal();
            deleteDialog.querySelector('button[type="submit"]')?.focus();

            return;
        }

        if (event.target.closest('[data-dialog-close]')) {
            deleteDialog.close();
        }
    });

    deleteDialog.addEventListener('click', (event) => {
        if (event.target === deleteDialog) {
            deleteDialog.close();
        }
    });
}

const testRequestForm = document.querySelector('[data-test-request-form]');

if (testRequestForm instanceof HTMLFormElement) {
    const bodyField = testRequestForm.querySelector('textarea[name$="[body]"]');
    const bodySize = testRequestForm.querySelector('[data-body-size]');

    if (bodyField instanceof HTMLTextAreaElement && bodySize) {
        const updateBodySize = () => {
            bodySize.textContent = String(new TextEncoder().encode(bodyField.value).length);
        };

        bodyField.addEventListener('input', updateBodySize);
        updateBodySize();
    }
}

const replayForm = document.querySelector('[data-replay-form]');

if (replayForm instanceof HTMLFormElement) {
    const methodField = replayForm.querySelector('[name$="[method]"]');
    const destinationField = replayForm.querySelector('[name$="[destinationUrl]"]');
    const headersField = replayForm.querySelector('[name$="[headers]"]');
    const bodyField = replayForm.querySelector('[name$="[body]"]');
    const modifiedBadge = replayForm.querySelector('[data-modified-badge]');
    const resetButton = document.querySelector('[data-replay-reset]');

    const originalMethod = replayForm.dataset.originalMethod ?? '';
    const originalDestination = replayForm.dataset.originalDestination ?? '';
    const originalHeaders = replayForm.dataset.originalHeaders ?? '';
    const originalBody = replayForm.dataset.originalBody ?? '';

    const normalizeLineEndings = (value) => value.replace(/\r\n/g, '\n');

    const updateModifiedState = () => {
        if (!modifiedBadge) {
            return;
        }

        modifiedBadge.hidden = methodField?.value === originalMethod
            && destinationField?.value === originalDestination
            && normalizeLineEndings(headersField?.value ?? '') === normalizeLineEndings(originalHeaders)
            && normalizeLineEndings(bodyField?.value ?? '') === normalizeLineEndings(originalBody);
    };

    const replayFields = [methodField, destinationField, headersField, bodyField];

    for (let index = 0; index < replayFields.length; index += 1) {
        replayFields[index]?.addEventListener('input', updateModifiedState);
        replayFields[index]?.addEventListener('change', updateModifiedState);
    }

    resetButton?.addEventListener('click', () => {
        if (methodField) {
            methodField.value = originalMethod;
        }

        if (destinationField) {
            destinationField.value = originalDestination;
        }

        if (headersField) {
            headersField.value = originalHeaders;
        }

        if (bodyField) {
            bodyField.value = originalBody;
        }

        updateModifiedState();
    });

    updateModifiedState();
}

const deleteHmacDialog = document.querySelector('#delete-hmac-dialog');

if (deleteHmacDialog && 'showModal' in deleteHmacDialog) {
    const deleteForm = deleteHmacDialog.querySelector('[data-hmac-delete-form]');
    const deleteToken = deleteHmacDialog.querySelector('[data-hmac-delete-token]');
    const deleteLabel = deleteHmacDialog.querySelector('[data-hmac-delete-label]');
    let deleteTrigger = null;

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const trigger = event.target.closest('[data-delete-hmac]');

        if (trigger) {
            if (!(deleteForm instanceof HTMLFormElement) || !(deleteToken instanceof HTMLInputElement)) {
                return;
            }

            deleteTrigger = trigger;
            deleteForm.action = trigger.dataset.hmacAction ?? deleteForm.action;
            deleteToken.value = trigger.dataset.hmacToken ?? '';

            if (deleteLabel) {
                deleteLabel.textContent = trigger.dataset.hmacLabel ?? '';
            }

            deleteHmacDialog.showModal();
            deleteHmacDialog.querySelector('button[type="submit"]')?.focus();

            return;
        }

        if (event.target.closest('[data-hmac-dialog-close]')) {
            deleteHmacDialog.close();
        }
    });

    deleteHmacDialog.addEventListener('click', (event) => {
        if (event.target === deleteHmacDialog) {
            deleteHmacDialog.close();
        }
    });

    deleteHmacDialog.addEventListener('close', () => {
        if (deleteTrigger instanceof HTMLElement) {
            deleteTrigger.focus();
        }

        deleteTrigger = null;
    });
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const toggle = event.target.closest('[data-hmac-secret-toggle]');

    if (!toggle) {
        return;
    }

    const target = document.querySelector(toggle.dataset.hmacSecretTarget ?? '');

    if (!target) {
        return;
    }

    target.hidden = !target.hidden;
    toggle.textContent = target.hidden ? 'Remplacer le secret' : 'Annuler le remplacement';
    toggle.setAttribute('aria-expanded', target.hidden ? 'false' : 'true');

    const secretInput = target.querySelector('input');

    if (!target.hidden) {
        secretInput?.focus();

        return;
    }

    if (secretInput instanceof HTMLInputElement) {
        secretInput.value = '';
    }

    toggle.focus();
});

const featureFilters = document.querySelectorAll('[data-feature-filter]');
const featureCards = document.querySelectorAll('[data-feature-category]');

if (featureFilters.length > 0 && featureCards.length > 0) {
    const featureEmptyState = document.querySelector('[data-feature-empty]');
    const featureStatus = document.querySelector('[data-feature-status]');

    const updateFeatureCards = () => {
        const selectedCategories = new Set();

        for (const filter of featureFilters) {
            if (filter.checked) {
                selectedCategories.add(filter.value);
            }
        }

        let visibleCount = 0;

        for (const card of featureCards) {
            const isVisible = selectedCategories.has(card.dataset.featureCategory ?? '');
            card.hidden = !isVisible;

            if (isVisible) {
                visibleCount += 1;
            }
        }

        if (featureEmptyState) {
            featureEmptyState.hidden = 0 !== visibleCount;
        }

        if (featureStatus) {
            featureStatus.textContent = `${visibleCount} module${visibleCount > 1 ? 's' : ''} affiché${visibleCount > 1 ? 's' : ''}`;
        }
    };

    for (const filter of featureFilters) {
        filter.addEventListener('change', updateFeatureCards);
    }

    updateFeatureCards();
}

const hmacValidationForm = document.querySelector('[data-hmac-validation-form]');

if (hmacValidationForm instanceof HTMLFormElement) {
    const requestSelect = hmacValidationForm.querySelector('[name$="[capturedRequest]"]');
    const configurationSelect = hmacValidationForm.querySelector('[name$="[hmacConfiguration]"]');

    if (requestSelect instanceof HTMLSelectElement && configurationSelect instanceof HTMLSelectElement) {
        const updateConfigurationChoices = () => {
            const selectedRequest = requestSelect.selectedOptions[0];
            const endpointId = selectedRequest?.dataset.endpoint ?? '';
            let selectedIsCompatible = '' === configurationSelect.value;

            for (const option of configurationSelect.options) {
                if ('' === option.value) {
                    continue;
                }

                const matches = '' === endpointId || option.dataset.endpoint === endpointId;
                option.disabled = !matches;

                if (matches && option.selected) {
                    selectedIsCompatible = true;
                }
            }

            if (!selectedIsCompatible) {
                configurationSelect.value = '';
            }
        };

        requestSelect.addEventListener('change', updateConfigurationChoices);
        updateConfigurationChoices();
    }
}
