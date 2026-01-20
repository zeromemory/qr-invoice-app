/**
 * QR Invoice App - Main JavaScript
 */

(function() {
    'use strict';

    // App configuration
    const App = {
        baseUrl: '',
        csrfToken: '',

        init: function() {
            this.baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';
            this.csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';

            this.initTooltips();
            this.initPopovers();
            this.initConfirmDialogs();
            this.initAjaxForms();
            this.initAutoHideAlerts();
            this.initItemRows();
        },

        // Initialize Bootstrap tooltips
        initTooltips: function() {
            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
        },

        // Initialize Bootstrap popovers
        initPopovers: function() {
            const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
            popoverTriggerList.forEach(el => new bootstrap.Popover(el));
        },

        // Initialize confirmation dialogs
        initConfirmDialogs: function() {
            document.querySelectorAll('[data-confirm]').forEach(element => {
                element.addEventListener('click', function(e) {
                    const message = this.dataset.confirm || 'Are you sure?';
                    if (!confirm(message)) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                });
            });
        },

        // Initialize AJAX forms
        initAjaxForms: function() {
            document.querySelectorAll('form[data-ajax]').forEach(form => {
                form.addEventListener('submit', async function(e) {
                    e.preventDefault();

                    const submitBtn = form.querySelector('[type="submit"]');
                    const originalText = submitBtn?.innerHTML;

                    // Show loading state
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="loading-spinner me-2"></span>Processing...';
                    }

                    try {
                        const formData = new FormData(form);
                        const response = await fetch(form.action, {
                            method: form.method || 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const result = await response.json();

                        if (result.success) {
                            if (result.redirect) {
                                window.location.href = result.redirect;
                            } else if (result.message) {
                                App.showAlert(result.message, 'success');
                            }
                        } else {
                            App.showAlert(result.error || 'An error occurred', 'danger');
                        }
                    } catch (error) {
                        console.error('Form submission error:', error);
                        App.showAlert('Network error. Please try again.', 'danger');
                    } finally {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                        }
                    }
                });
            });
        },

        // Auto-hide alerts after delay
        initAutoHideAlerts: function() {
            document.querySelectorAll('.alert.alert-dismissible').forEach(alert => {
                if (!alert.classList.contains('alert-danger')) {
                    setTimeout(() => {
                        const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                        bsAlert.close();
                    }, 5000);
                }
            });
        },

        // Initialize dynamic item rows (for invoice items)
        initItemRows: function() {
            const container = document.getElementById('items-container');
            if (!container) return;

            // Add item button
            document.getElementById('add-item')?.addEventListener('click', function() {
                const template = document.getElementById('item-template');
                if (template) {
                    const clone = template.content.cloneNode(true);
                    const index = container.querySelectorAll('.item-row').length;

                    // Update field names
                    clone.querySelectorAll('[name]').forEach(field => {
                        field.name = field.name.replace('[0]', `[${index}]`);
                    });

                    container.appendChild(clone);
                    App.updateItemNumbers();
                }
            });

            // Remove item (delegated event)
            container.addEventListener('click', function(e) {
                if (e.target.closest('.remove-item')) {
                    e.target.closest('.item-row').remove();
                    App.updateItemNumbers();
                    App.calculateTotals();
                }
            });

            // Calculate on input
            container.addEventListener('input', function(e) {
                if (e.target.matches('.item-qty, .item-price')) {
                    App.calculateTotals();
                }
            });
        },

        // Update item numbers
        updateItemNumbers: function() {
            document.querySelectorAll('.item-row').forEach((row, index) => {
                const numberEl = row.querySelector('.item-number');
                if (numberEl) {
                    numberEl.textContent = index + 1;
                }
            });
        },

        // Calculate totals
        calculateTotals: function() {
            let subtotal = 0;

            document.querySelectorAll('.item-row').forEach(row => {
                const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
                const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
                const total = qty * price;

                const totalEl = row.querySelector('.item-total');
                if (totalEl) {
                    totalEl.textContent = App.formatCurrency(total);
                }

                subtotal += total;
            });

            // Update totals display
            const taxRate = parseFloat(document.getElementById('tax-rate')?.value) || 10;
            const tax = subtotal * (taxRate / 100);
            const total = subtotal + tax;

            document.getElementById('subtotal')?.textContent && (document.getElementById('subtotal').textContent = App.formatCurrency(subtotal));
            document.getElementById('tax')?.textContent && (document.getElementById('tax').textContent = App.formatCurrency(tax));
            document.getElementById('total')?.textContent && (document.getElementById('total').textContent = App.formatCurrency(total));
        },

        // Show alert message
        showAlert: function(message, type = 'info') {
            const alertContainer = document.querySelector('.alert-container') || document.querySelector('main');
            const alertHtml = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${this.escapeHtml(message)}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;

            alertContainer.insertAdjacentHTML('afterbegin', alertHtml);

            // Auto-hide non-error alerts
            if (type !== 'danger') {
                setTimeout(() => {
                    const alert = alertContainer.querySelector('.alert');
                    if (alert) {
                        const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                        bsAlert.close();
                    }
                }, 5000);
            }
        },

        // Show toast notification
        showToast: function(message, type = 'info') {
            let toastContainer = document.querySelector('.toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.className = 'toast-container';
                document.body.appendChild(toastContainer);
            }

            const icons = {
                success: 'check-circle-fill',
                danger: 'exclamation-triangle-fill',
                warning: 'exclamation-circle-fill',
                info: 'info-circle-fill'
            };

            const toastHtml = `
                <div class="toast align-items-center text-bg-${type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="bi bi-${icons[type] || 'info-circle-fill'} me-2"></i>
                            ${this.escapeHtml(message)}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;

            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            const toastEl = toastContainer.lastElementChild;
            const toast = new bootstrap.Toast(toastEl, { autohide: true, delay: 3000 });
            toast.show();

            toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
        },

        // Format currency
        formatCurrency: function(amount) {
            const symbol = document.querySelector('[data-currency-symbol]')?.dataset.currencySymbol || '$';
            return symbol + parseFloat(amount).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        // Escape HTML
        escapeHtml: function(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        // AJAX request helper
        ajax: async function(url, options = {}) {
            const defaults = {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };

            if (options.json) {
                defaults.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(options.json);
                delete options.json;
            }

            const config = { ...defaults, ...options };

            try {
                const response = await fetch(url, config);
                return await response.json();
            } catch (error) {
                console.error('AJAX error:', error);
                throw error;
            }
        },

        // Print invoice
        printInvoice: function() {
            window.print();
        },

        // Download invoice
        downloadInvoice: function(invoiceId) {
            window.location.href = `${this.baseUrl}/api/download.php?id=${invoiceId}`;
        },

        // Export invoices
        exportInvoices: function(format = 'csv', filters = {}) {
            const params = new URLSearchParams({ format, ...filters });
            window.location.href = `${this.baseUrl}/api/export.php?${params}`;
        }
    };

    // Invoice specific functions
    const InvoiceActions = {
        accept: async function(invoiceId) {
            if (!confirm('Accept this invoice? A PDF will be generated and saved.')) {
                return;
            }

            // Find and disable the accept button
            const acceptBtn = document.querySelector('[onclick*="InvoiceActions.accept"]');
            const originalText = acceptBtn?.innerHTML;
            if (acceptBtn) {
                acceptBtn.disabled = true;
                acceptBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            }

            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 30000); // 30 second timeout

                const response = await fetch('../api/save-invoice.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        invoice_id: invoiceId,
                        csrf_token: App.csrfToken
                    }),
                    signal: controller.signal
                });

                clearTimeout(timeoutId);
                const result = await response.json();

                if (result.success) {
                    App.showToast('Invoice accepted successfully!', 'success');
                    if (result.redirect) {
                        setTimeout(() => window.location.href = result.redirect, 1000);
                    }
                } else {
                    App.showAlert(result.error || 'Failed to accept invoice', 'danger');
                    // Re-enable button on error
                    if (acceptBtn) {
                        acceptBtn.disabled = false;
                        acceptBtn.innerHTML = originalText;
                    }
                }
            } catch (error) {
                if (error.name === 'AbortError') {
                    App.showAlert('Request timed out. The invoice may have been accepted. Please refresh the page.', 'warning');
                } else {
                    App.showAlert('Network error. Please try again.', 'danger');
                }
                // Re-enable button on error
                if (acceptBtn) {
                    acceptBtn.disabled = false;
                    acceptBtn.innerHTML = originalText;
                }
            }
        },

        reject: async function(invoiceId) {
            const reason = prompt('Please provide a reason for rejection (optional):');
            if (reason === null) {
                return; // User cancelled
            }

            // Find and disable the reject button
            const rejectBtn = document.querySelector('[onclick*="InvoiceActions.reject"]');
            const originalText = rejectBtn?.innerHTML;
            if (rejectBtn) {
                rejectBtn.disabled = true;
                rejectBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            }

            try {
                const result = await App.ajax('../api/reject-invoice.php', {
                    json: {
                        invoice_id: invoiceId,
                        reason: reason,
                        csrf_token: App.csrfToken
                    }
                });

                if (result.success) {
                    App.showToast('Invoice rejected.', 'warning');
                    if (result.redirect) {
                        setTimeout(() => window.location.href = result.redirect, 1000);
                    }
                } else {
                    App.showAlert(result.error || 'Failed to reject invoice', 'danger');
                    if (rejectBtn) {
                        rejectBtn.disabled = false;
                        rejectBtn.innerHTML = originalText;
                    }
                }
            } catch (error) {
                App.showAlert('Network error. Please try again.', 'danger');
                if (rejectBtn) {
                    rejectBtn.disabled = false;
                    rejectBtn.innerHTML = originalText;
                }
            }
        },

        sendEmail: async function(invoiceId) {
            const modal = document.getElementById('emailModal');
            if (modal) {
                const bsModal = new bootstrap.Modal(modal);
                modal.querySelector('[name="invoice_id"]').value = invoiceId;
                bsModal.show();
            }
        },

        delete: async function(invoiceId) {
            if (!confirm('Are you sure you want to delete this invoice? This action cannot be undone.')) {
                return;
            }

            try {
                const result = await App.ajax('../api/delete-invoice.php', {
                    json: {
                        invoice_id: invoiceId,
                        csrf_token: App.csrfToken
                    }
                });

                if (result.success) {
                    App.showToast('Invoice deleted successfully.', 'success');
                    if (result.redirect) {
                        setTimeout(() => window.location.href = result.redirect, 1000);
                    }
                } else {
                    App.showAlert(result.error || 'Failed to delete invoice', 'danger');
                }
            } catch (error) {
                App.showAlert('Network error. Please try again.', 'danger');
            }
        }
    };

    // Initialize on DOM ready
    document.addEventListener('DOMContentLoaded', function() {
        App.init();
    });

    // Expose to global scope
    window.App = App;
    window.InvoiceActions = InvoiceActions;
})();
