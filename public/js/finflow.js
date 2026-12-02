(function () {
    'use strict';

    const THEME_KEY = 'color-scheme';

    function getSystemTheme() {
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function applyTheme(storedValue) {
        const meta = document.querySelector('meta[name="color-scheme"]');
        const resolved = storedValue === 'dark' || storedValue === 'light'
            ? storedValue
            : getSystemTheme();

        if (meta) {
            meta.setAttribute('content', storedValue || 'light dark');
        }

        document.documentElement.setAttribute('data-bs-theme', resolved);
        updateThemeButtons(storedValue || 'system', resolved);
        document.dispatchEvent(new CustomEvent('finflow:theme-changed', { detail: { resolved, preference: storedValue || 'system' } }));
    }

    function updateThemeButtons(preference, resolved) {
        document.querySelectorAll('[data-theme-icon]').forEach((el) => {
            const target = el.getAttribute('data-theme-icon');
            el.classList.toggle('d-none', target !== resolved);
        });
        document.querySelectorAll('[data-theme-choice]').forEach((btn) => {
            const active = btn.getAttribute('data-theme-choice') === preference;
            btn.classList.toggle('active', active);
        });
    }

    function setThemePreference(choice, syncServer = true) {
        try {
            if (choice === 'system' || !choice) {
                localStorage.removeItem(THEME_KEY);
                applyTheme(null);
            } else {
                localStorage.setItem(THEME_KEY, choice);
                applyTheme(choice);
            }
        } catch (e) {
            applyTheme(choice === 'system' ? null : choice);
        }

        if (syncServer && window.FINFLOW_ROUTES && window.FINFLOW_ROUTES.themePreference) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (token) {
                fetch(window.FINFLOW_ROUTES.themePreference, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ theme_preference: choice || 'system' }),
                }).catch(() => {});
            }
        }
    }

    function initTheme() {
        let stored = null;
        try {
            stored = localStorage.getItem(THEME_KEY);
        } catch (e) {
            stored = null;
        }
        applyTheme(stored);

        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            let current = null;
            try {
                current = localStorage.getItem(THEME_KEY);
            } catch (e) {
                current = null;
            }
            if (!current) {
                applyTheme(null);
            }
        });

        window.addEventListener('storage', (event) => {
            if (event.key === THEME_KEY) {
                applyTheme(event.newValue);
            }
        });

        document.querySelectorAll('[data-action="toggle-theme"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                let currentStored = null;
                try {
                    currentStored = localStorage.getItem(THEME_KEY);
                } catch (e) {}
                const currentlyRendered = currentStored || getSystemTheme();
                const target = currentlyRendered === 'dark' ? 'light' : 'dark';
                const sys = getSystemTheme();
                setThemePreference(target === sys ? 'system' : target);
            });
        });

        document.querySelectorAll('[data-theme-choice]').forEach((btn) => {
            btn.addEventListener('click', () => {
                setThemePreference(btn.getAttribute('data-theme-choice'));
            });
        });
    }

    function initSidebar() {
        const sidebar = document.getElementById('ffSidebar');
        const backdrop = document.getElementById('ffSidebarBackdrop');
        const openBtn = document.getElementById('ffSidebarOpen');
        const closeBtn = document.getElementById('ffSidebarClose');

        if (!sidebar) return;

        function openSidebar() {
            sidebar.classList.add('open');
            backdrop?.classList.add('show');
        }

        function closeSidebar() {
            sidebar.classList.remove('open');
            backdrop?.classList.remove('show');
        }

        openBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                closeSidebar();
            }
        });
    }

    function initToasts() {
        document.querySelectorAll('.toast.ff-auto-toast').forEach((toastEl) => {
            if (window.bootstrap && window.bootstrap.Toast) {
                const toast = new window.bootstrap.Toast(toastEl, { delay: 4500 });
                toast.show();
            }
        });
    }

    function initDeleteConfirmModal() {
        const modalEl = document.getElementById('ffConfirmDeleteModal');
        const formEl = document.getElementById('ffConfirmDeleteForm');
        const msgEl = document.getElementById('ffConfirmDeleteMessage');

        if (!modalEl || !formEl) return;

        const bsModal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-confirm-delete]');
            if (!trigger) return;

            e.preventDefault();
            const action = trigger.getAttribute('data-action');
            const message = trigger.getAttribute('data-message') || 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';

            formEl.setAttribute('action', action);
            if (msgEl) msgEl.textContent = message;
            bsModal?.show();
        });
    }

    function initFormLoadingStates() {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-loading')) {
                return;
            }
            const submitBtn = form.querySelector('button[type="submit"]:not([data-no-loading])');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.dataset.originalHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
            }
        });
    }

    function initTransactionModal() {
        const modalEl = document.getElementById('transactionFormModal');
        if (!modalEl) return;

        const form = document.getElementById('txModalForm');
        const methodInput = document.getElementById('txModalMethod');
        const modalTitle = document.getElementById('txModalTitle');
        const typeSelect = document.getElementById('txType');
        const titleInput = document.getElementById('txTitle');
        const amountInput = document.getElementById('txAmount');
        const categoryGroup = document.getElementById('txCategoryGroup');
        const categorySelect = document.getElementById('txCategory');
        const destGroup = document.getElementById('txDestinationGroup');
        const destSelect = document.getElementById('txDestinationAccount');
        const accountSelect = document.getElementById('txAccount');
        const accountLabel = document.getElementById('txAccountLabel');
        const dateInput = document.getElementById('txDate');
        const paymentInput = document.getElementById('txPaymentMethod');
        const notesInput = document.getElementById('txNotes');
        const attachmentExisting = document.getElementById('txExistingAttachment');
        const attachmentLink = document.getElementById('txExistingAttachmentLink');
        const removeAttachmentCheck = document.getElementById('txRemoveAttachment');

        function syncTypeFields() {
            const type = typeSelect.value;
            const isTransfer = type === 'transfer';

            categoryGroup.classList.toggle('d-none', isTransfer);
            categorySelect.required = !isTransfer;

            destGroup.classList.toggle('d-none', !isTransfer);
            destSelect.required = isTransfer;

            if (accountLabel) {
                if (type === 'income') {
                    accountLabel.textContent = 'Rekening Tujuan (Penerima)';
                } else if (type === 'transfer') {
                    accountLabel.textContent = 'Rekening Sumber';
                } else {
                    accountLabel.textContent = 'Rekening Sumber';
                }
            }

            // Filter category options by type
            if (!isTransfer) {
                let firstValid = null;
                Array.from(categorySelect.options).forEach((opt) => {
                    if (!opt.value) return;
                    const optType = opt.getAttribute('data-type');
                    const matches = optType === type;
                    opt.hidden = !matches;
                    opt.disabled = !matches;
                    if (matches && !firstValid) {
                        firstValid = opt.value;
                    }
                });
                const selectedOpt = categorySelect.selectedOptions[0];
                if (!selectedOpt || !selectedOpt.value || selectedOpt.disabled) {
                    categorySelect.value = firstValid || '';
                }
            }
        }

        typeSelect?.addEventListener('change', syncTypeFields);

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-tx-modal]');
            if (!btn) return;

            const mode = btn.getAttribute('data-tx-modal');
            if (mode === 'create') {
                const defaultType = btn.getAttribute('data-default-type') || 'expense';
                modalTitle.textContent = 'Tambah Transaksi Baru';
                form.setAttribute('action', btn.getAttribute('data-store-url'));
                methodInput.value = 'POST';
                form.reset();
                typeSelect.value = defaultType;
                dateInput.value = new Date().toISOString().split('T')[0];
                attachmentExisting?.classList.add('d-none');
                if (removeAttachmentCheck) removeAttachmentCheck.checked = false;
                syncTypeFields();
            } else if (mode === 'edit') {
                modalTitle.textContent = 'Edit Transaksi';
                form.setAttribute('action', btn.getAttribute('data-update-url'));
                methodInput.value = 'PUT';
                typeSelect.value = btn.getAttribute('data-type') || 'expense';
                syncTypeFields();
                titleInput.value = btn.getAttribute('data-title') || '';
                amountInput.value = btn.getAttribute('data-amount') || '';
                accountSelect.value = btn.getAttribute('data-account-id') || '';
                destSelect.value = btn.getAttribute('data-destination-account-id') || '';
                categorySelect.value = btn.getAttribute('data-category-id') || '';
                dateInput.value = btn.getAttribute('data-date') || '';
                paymentInput.value = btn.getAttribute('data-payment-method') || '';
                notesInput.value = btn.getAttribute('data-notes') || '';
                if (removeAttachmentCheck) removeAttachmentCheck.checked = false;

                const attUrl = btn.getAttribute('data-attachment-url');
                if (attUrl && attachmentExisting && attachmentLink) {
                    attachmentLink.setAttribute('href', attUrl);
                    attachmentExisting.classList.remove('d-none');
                } else {
                    attachmentExisting?.classList.add('d-none');
                }
            }
        });

        syncTypeFields();
    }

    window.FinFlow = {
        formatRupiah(value) {
            const num = Number(value || 0);
            const prefix = num < 0 ? '-Rp ' : 'Rp ';
            return prefix + Math.abs(num).toLocaleString('id-ID', { maximumFractionDigits: 0 });
        },
        getChartColors() {
            const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            return {
                text: isDark ? '#cbd5e1' : '#475569',
                grid: isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 41, 74, 0.08)',
                tooltipBg: isDark ? '#0f172a' : '#0f294a',
            };
        },
        showToast(message, variant = 'success') {
            const container = document.getElementById('ffToastContainer');
            if (!container || !window.bootstrap) return;
            const bgClass = variant === 'danger' ? 'text-bg-danger' : 'text-bg-success';
            const el = document.createElement('div');
            el.className = `toast align-items-center ${bgClass} border-0 shadow-lg`;
            el.setAttribute('role', 'alert');
            el.innerHTML = `<div class="d-flex"><div class="toast-body fw-medium"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
            el.querySelector('.toast-body').textContent = message;
            container.appendChild(el);
            const toast = new window.bootstrap.Toast(el, { delay: 4000 });
            toast.show();
            el.addEventListener('hidden.bs.toast', () => el.remove());
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        initTheme();
        initSidebar();
        initToasts();
        initDeleteConfirmModal();
        initFormLoadingStates();
        initTransactionModal();

        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    });
})();
