/**
 * RONGKORI Lightweight Vanilla JS (No Node/Build Required)
 */
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }

    // Mobile drawer toggle
    const menuBtn = document.getElementById('mobileMenuBtn');
    const drawer = document.getElementById('mobileDrawer');
    if (menuBtn && drawer) {
        menuBtn.addEventListener('click', () => {
            const isHidden = drawer.hasAttribute('hidden');
            if (isHidden) {
                drawer.removeAttribute('hidden');
                menuBtn.setAttribute('aria-expanded', 'true');
            } else {
                drawer.setAttribute('hidden', '');
                menuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Flash alert dismiss
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    // Product detail gallery thumbnail switcher
    const mainImg = document.getElementById('mainProductImg');
    document.querySelectorAll('.thumb-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const src = btn.getAttribute('data-img-src');
            if (mainImg && src) {
                mainImg.setAttribute('src', src);
                document.querySelectorAll('.thumb-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
            }
        });
    });

    // Product quantity stepper
    document.querySelectorAll('.qty-stepper').forEach((stepper) => {
        const input = stepper.querySelector('input[type="number"]');
        const dec = stepper.querySelector('.qty-dec');
        const inc = stepper.querySelector('.qty-inc');
        if (!input) return;

        const min = parseInt(input.getAttribute('min') || '1', 10);
        const max = parseInt(input.getAttribute('max') || '50', 10);

        if (dec) {
            dec.addEventListener('click', () => {
                const val = parseInt(input.value || '1', 10);
                input.value = String(Math.max(min, val - 1));
            });
        }
        if (inc) {
            inc.addEventListener('click', () => {
                const val = parseInt(input.value || '1', 10);
                input.value = String(Math.min(max, val + 1));
            });
        }
    });

    // Checkout: dynamic shipping preview & manual payment instructions
    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        const districtInput = document.getElementById('coDistrict');
        const shippingValEl = document.getElementById('checkoutShippingVal');
        const totalValEl = document.getElementById('checkoutTotalVal');
        const insideFee = parseFloat(checkoutForm.dataset.insideDhaka || '60');
        const outsideFee = parseFloat(checkoutForm.dataset.outsideDhaka || '120');
        const isFree = checkoutForm.dataset.freeShipping === '1';
        const netMerchandise = parseFloat(checkoutForm.dataset.netMerchandise || '0');

        const updateShippingPreview = () => {
            if (!districtInput || !shippingValEl || !totalValEl || isFree) return;
            const raw = districtInput.value.trim().toLowerCase();
            const isDhaka = raw === '' || raw === 'dhaka' || raw === 'ঢাকা';
            const fee = isDhaka ? insideFee : outsideFee;
            const total = netMerchandise + fee;
            shippingValEl.textContent = '৳ ' + Math.round(fee).toLocaleString('en-US');
            totalValEl.textContent = '৳ ' + Math.round(total).toLocaleString('en-US');
        };

        if (districtInput) {
            districtInput.addEventListener('input', updateShippingPreview);
        }

        const manualBox = document.getElementById('manualPaymentFields');
        const instructionBox = document.getElementById('manualInstructionText');
        const trxInput = document.getElementById('coTrxId');
        const instructions = window.RONGKORI_PAYMENT_INSTRUCTIONS || {};

        const syncPaymentUi = (val) => {
            if (val === 'cod') {
                if (manualBox) manualBox.setAttribute('hidden', '');
                if (trxInput) trxInput.removeAttribute('required');
            } else {
                if (manualBox) manualBox.removeAttribute('hidden');
                if (instructionBox) instructionBox.textContent = instructions[val] || '';
                if (trxInput) trxInput.setAttribute('required', 'required');
            }
        };

        checkoutForm.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
            if (radio.checked) {
                syncPaymentUi(radio.value);
            }
            radio.addEventListener('change', () => {
                syncPaymentUi(radio.value);
            });
        });

        updateShippingPreview();
    }
});
