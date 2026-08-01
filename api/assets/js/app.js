// SmartTech Store - App JS

// Mobile nav toggle
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (toggle && navLinks) {
        toggle.addEventListener('click', function () {
            navLinks.classList.toggle('open');
        });
    }

    // Payment method toggle
    const paymentOpts = document.querySelectorAll('.payment-opt');
    const cardFields = document.getElementById('cardFields');
    paymentOpts.forEach(function (opt) {
        opt.addEventListener('click', function () {
            paymentOpts.forEach(function (o) { o.classList.remove('selected'); });
            opt.classList.add('selected');
            const radio = opt.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                if (cardFields) {
                    cardFields.style.display = radio.value === 'Card' ? 'grid' : 'none';
                }
            }
        });
    });

    // Init card fields visibility
    if (cardFields) {
        const selected = document.querySelector('.payment-opt input:checked');
        cardFields.style.display = (!selected || selected.value === 'Card') ? 'grid' : 'none';
    }

    // Card number auto-format
    const cardInput = document.getElementById('cardNumber');
    if (cardInput) {
        cardInput.addEventListener('input', function () {
            let val = this.value.replace(/\D/g, '').slice(0, 16);
            this.value = val.replace(/(\d{4})/g, '$1 ').trim();
        });
    }

    // Expiry auto-format
    const expiryInput = document.getElementById('expiryInput');
    if (expiryInput) {
        expiryInput.addEventListener('input', function () {
            let val = this.value.replace(/\D/g, '').slice(0, 4);
            if (val.length >= 3) val = val.slice(0, 2) + '/' + val.slice(2);
            this.value = val;
        });
    }

    // Delete confirmation
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Admin edit collapse
    document.querySelectorAll('.edit-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(btn.getAttribute('data-target'));
            if (target) {
                const isOpen = target.style.display === 'grid';
                // Close all
                document.querySelectorAll('.edit-collapse').forEach(function (c) {
                    c.style.display = 'none';
                });
                document.querySelectorAll('.edit-toggle').forEach(function (b) {
                    b.classList.remove('active');
                });
                if (!isOpen) {
                    target.style.display = 'grid';
                    btn.classList.add('active');
                }
            }
        });
    });

    // Animate fade-up elements on scroll
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'none';
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.fade-up').forEach(function (el) {
        el.style.opacity = '0';
        el.style.transform = 'translateY(24px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });

    // Make whole product cards clickable (not just the image/name/Add button).
    // Any real link, button, or form control inside the card keeps its own behavior.
    document.addEventListener('click', function (e) {
        if (e.target.closest('a, button, input, form, textarea, select')) return;
        const card = e.target.closest('[data-href]');
        if (card) {
            window.location.href = card.dataset.href;
        }
    });
});
