// IST STORE - Vanilla JavaScript (zero external libraries)
// Provides: mobile nav toggle, password show/hide, live character counter,
// image preview + 1 MB check, live table/order filters, client-side validation,
// and XSS-safe delete/clear confirmations.

document.addEventListener('DOMContentLoaded', function () {
    const MAX_UPLOAD_BYTES = 1024 * 1024; // 1 MB
    const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    // 1. Mobile navigation menu toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            const isOpen = mainNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 2. Show / hide password toggle buttons
    document.querySelectorAll('.pw-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    // 3. Live character counter for textareas
    document.querySelectorAll('textarea[data-max-chars]').forEach(function (area) {
        const max = parseInt(area.getAttribute('data-max-chars'), 10) || 500;
        const counterId = area.getAttribute('data-counter-target');
        const counter = counterId ? document.getElementById(counterId) : null;
        if (!counter) return;

        function updateCounter() {
            const len = area.value.length;
            counter.textContent = len + ' / ' + max;
            counter.classList.remove('is-warn', 'is-limit');
            if (len >= max) {
                counter.classList.add('is-limit');
            } else if (len >= Math.floor(max * 0.85)) {
                counter.classList.add('is-warn');
            }
        }

        area.addEventListener('input', updateCounter);
        updateCounter();
    });

    // 4. Live image preview + file extension and 1 MB size validation
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (fileInput) {
        const previewId = fileInput.getAttribute('data-preview');
        const preview = previewId ? document.getElementById(previewId) : null;
        const metaId = fileInput.getAttribute('data-file-meta');
        const meta = metaId ? document.getElementById(metaId) : null;

        fileInput.addEventListener('change', function () {
            if (meta) {
                meta.textContent = '';
                meta.classList.remove('is-ok', 'is-error');
            }
            if (!fileInput.files || !fileInput.files[0]) return;

            const file = fileInput.files[0];
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const sizeKB = (file.size / 1024).toFixed(1);

            if (ALLOWED_EXT.indexOf(ext) === -1) {
                if (meta) {
                    meta.textContent = 'Unsupported file type (.' + ext + '). Use JPG, PNG, GIF, or WEBP.';
                    meta.classList.add('is-error');
                }
                fileInput.classList.add('input-invalid');
                return;
            }

            if (file.size > MAX_UPLOAD_BYTES) {
                if (meta) {
                    meta.textContent = 'Selected file is ' + (file.size / (1024 * 1024)).toFixed(2) + ' MB (limit is 1.00 MB).';
                    meta.classList.add('is-error');
                }
                fileInput.classList.add('input-invalid');
                return;
            }

            fileInput.classList.remove('input-invalid');
            if (meta) {
                meta.textContent = 'Ready to upload: ' + file.name + ' (' + sizeKB + ' KB)';
                meta.classList.add('is-ok');
            }

            if (preview) {
                const reader = new FileReader();
                reader.onload = function (ev) {
                    preview.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // 5. Live filter for tables (admin.php) and order cards (admin_orders.php)
    document.querySelectorAll('input[data-filter-target]').forEach(function (input) {
        const selector = input.getAttribute('data-filter-target');
        const statusSelId = input.getAttribute('data-status-select');
        const statusSelect = statusSelId ? document.querySelector(statusSelId) : null;
        const countId = input.getAttribute('data-count-target');
        const countEl = countId ? document.querySelector(countId) : null;

        function applyFilter() {
            const term = input.value.trim().toLowerCase();
            const wantedStatus = statusSelect ? statusSelect.value.trim().toLowerCase() : '';
            const items = document.querySelectorAll(selector);
            let visible = 0;

            items.forEach(function (item) {
                const haystack = (item.getAttribute('data-search') || item.textContent || '').toLowerCase();
                const itemStatus = (item.getAttribute('data-status') || '').toLowerCase();
                const matchesText = term === '' || haystack.indexOf(term) !== -1;
                const matchesStatus = wantedStatus === '' || itemStatus === wantedStatus;
                const show = matchesText && matchesStatus;
                item.classList.toggle('is-hidden', !show);
                if (show) visible++;
            });

            if (countEl) {
                countEl.textContent = 'Showing ' + visible + ' of ' + items.length;
            }
        }

        input.addEventListener('input', applyFilter);
        if (statusSelect) {
            statusSelect.addEventListener('change', applyFilter);
        }
        applyFilter();
    });

    // 6. Safe confirmation prompt without inline onsubmit JavaScript
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            const msg = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                ev.preventDefault();
            }
        });
    });

    // Helper functions for inline validation errors
    function clearErrors(form) {
        form.querySelectorAll('.field-error').forEach(function (el) {
            el.remove();
        });
        form.querySelectorAll('.input-invalid').forEach(function (el) {
            el.classList.remove('input-invalid');
        });
    }

    function setError(input, message) {
        if (!input) return;
        input.classList.add('input-invalid');
        const err = document.createElement('span');
        err.className = 'field-error';
        err.textContent = message;
        const container = input.closest('.password-wrap') || input;
        container.insertAdjacentElement('afterend', err);
    }

    function isValidEmail(val) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
    }

    // 7. Client-side form validation (server-side validation remains authoritative)
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            clearErrors(form);
            const mode = form.getAttribute('data-validate');
            let firstInvalid = null;

            function fail(el, msg) {
                setError(el, msg);
                if (!firstInvalid) firstInvalid = el;
            }

            if (mode === 'login') {
                const email = form.querySelector('[name="email"]');
                const password = form.querySelector('[name="password"]');
                if (!email.value.trim() || !isValidEmail(email.value.trim())) {
                    fail(email, 'Please enter a valid email address.');
                }
                if (!password.value) {
                    fail(password, 'Please enter your password.');
                }
            }

            if (mode === 'register') {
                const name = form.querySelector('[name="full_name"]');
                const email = form.querySelector('[name="email"]');
                const password = form.querySelector('[name="password"]');
                const confirm = form.querySelector('[name="password_confirm"]');
                if (name.value.trim().length < 2) {
                    fail(name, 'Full name must be at least 2 characters.');
                }
                if (!isValidEmail(email.value.trim())) {
                    fail(email, 'Please enter a valid email address.');
                }
                if (password.value.length < 6) {
                    fail(password, 'Password must be at least 6 characters.');
                }
                if (confirm.value !== password.value) {
                    fail(confirm, 'Passwords do not match.');
                }
            }

            if (mode === 'product') {
                const name = form.querySelector('[name="name"]');
                const category = form.querySelector('[name="category_id"]');
                const price = form.querySelector('[name="price"]');
                const stock = form.querySelector('[name="stock"]');
                const desc = form.querySelector('[name="description"]');
                const image = form.querySelector('[name="image"]');

                if (name.value.trim().length < 2) {
                    fail(name, 'Product name must be at least 2 characters.');
                }
                if (!category.value) {
                    fail(category, 'Please select a category.');
                }
                if (isNaN(parseFloat(price.value)) || parseFloat(price.value) <= 0) {
                    fail(price, 'Price must be greater than 0.');
                }
                if (stock.value === '' || parseInt(stock.value, 10) < 0 || !Number.isInteger(Number(stock.value))) {
                    fail(stock, 'Stock must be a non-negative whole number.');
                }
                if (desc.value.trim().length < 5) {
                    fail(desc, 'Description must be at least 5 characters.');
                }
                if (image && image.files && image.files[0]) {
                    const f = image.files[0];
                    const ext = (f.name.split('.').pop() || '').toLowerCase();
                    if (ALLOWED_EXT.indexOf(ext) === -1) {
                        fail(image, 'Only JPG, JPEG, PNG, GIF, or WEBP files are allowed.');
                    } else if (f.size > MAX_UPLOAD_BYTES) {
                        fail(image, 'Image size must be 1 MB or smaller.');
                    }
                }
            }

            if (mode === 'category') {
                const catName = form.querySelector('[name="cat_name"]');
                if (catName.value.trim().length < 2) {
                    fail(catName, 'Category name must be at least 2 characters.');
                }
            }

            if (mode === 'qty') {
                const qty = form.querySelector('[name="quantity"]');
                if (qty && !qty.disabled) {
                    const val = Number(qty.value);
                    const stock = parseInt(qty.getAttribute('data-stock') || '0', 10);
                    if (!Number.isInteger(val) || val < 1) {
                        fail(qty, 'Quantity must be at least 1.');
                    } else if (stock === 0) {
                        fail(qty, 'This item is currently sold out.');
                    } else if (val > stock) {
                        fail(qty, 'Only ' + stock + ' available in stock.');
                    }
                }
            }

            if (firstInvalid) {
                ev.preventDefault();
                firstInvalid.focus();
            }
        });
    });
});
