document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const overlay = document.getElementById('sidebarOverlay');

    if (sidebar && menuToggle && sidebarClose && overlay) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.add('open');
            overlay.classList.add('show');
        });

        function closeSidebar() {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
        }

        sidebarClose.addEventListener('click', closeSidebar);
        overlay.addEventListener('click', closeSidebar);

        document.querySelectorAll('.menu-item').forEach(function (item) {
            item.addEventListener('click', closeSidebar);
        });
    }

    const validationDialog = document.querySelector('[data-validation-dialog]');
    const validationForm = validationDialog?.querySelector('[data-validation-form]');
    const validationComment = validationDialog?.querySelector('[name="commentaire"]');

    document.querySelectorAll('[data-validation-trigger]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!(validationDialog instanceof HTMLDialogElement) || !validationForm) {
                return;
            }

            const decision = button.dataset.validationDecision;
            const isApproval = decision === 'approve';
            const title = validationDialog.querySelector('[data-validation-title]');
            const submit = validationDialog.querySelector('[data-validation-submit]');
            const actionUrl = button.dataset.validationUrl;

            if (!actionUrl) {
                return;
            }

            validationForm.action = actionUrl;
            if (title) {
                title.textContent = isApproval ? 'Accepter la demande' : 'Refuser la demande';
            }
            if (submit) {
                submit.textContent = isApproval ? 'Accepter et envoyer' : 'Refuser et envoyer';
            }
            if (validationComment instanceof HTMLTextAreaElement) {
                validationComment.value = '';
            }

            validationDialog.showModal();
            validationComment?.focus();
        });
    });

    validationDialog?.querySelectorAll('[data-validation-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (validationDialog instanceof HTMLDialogElement) {
                validationDialog.close();
            }
        });
    });

    const form = document.querySelector('[data-demande-form]');
    if (!form) {
        return;
    }

    const lines = form.querySelector('[data-lines]');
    const template = document.querySelector('[data-line-template]');
    const addButton = form.querySelector('[data-add-line]');

    addButton?.addEventListener('click', function () {
        if (template && lines) {
            lines.append(template.content.cloneNode(true));
        }
    });

    lines?.addEventListener('click', function (event) {
        const target = event.target;
        if (!(target instanceof Element) || !target.closest('[data-remove-line]')) {
            return;
        }

        const row = target.closest('[data-line]');
        if (!row) {
            return;
        }

        if (lines.querySelectorAll('[data-line]').length > 1) {
            row.remove();
            return;
        }

        row.querySelectorAll('select, input').forEach(function (field) {
            field.value = '';
        });
    });
});