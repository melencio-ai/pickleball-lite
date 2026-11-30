(() => {
    function update(section) {
        const expiry = Number(section.dataset.staffPaymentExpires);
        if (!expiry) return;
        const seconds = Math.max(0, expiry - Math.floor(Date.now() / 1000));
        const countdown = section.querySelector('[data-staff-payment-countdown]');
        if (countdown) countdown.textContent = seconds ? String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0') : 'Expired';
        if (!seconds) {
            section.querySelector('[data-staff-payment-active]').hidden = true;
            section.querySelector('[data-staff-payment-expired]').hidden = false;
            section.querySelector('[data-staff-payment-status]').textContent = 'Expired';
        }
    }

    function initialize(root = document) {
        root.querySelectorAll('[data-staff-payment]').forEach(section => {
            update(section);
            const canvas = section.querySelector('[data-staff-payment-qr]');
            if (!canvas || canvas.dataset.rendered || typeof qrcode !== 'function') return;
            try {
                qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
                const qr = qrcode(0, 'M');
                qr.addData(canvas.dataset.staffPaymentQr);
                qr.make();
                const count = qr.getModuleCount(), size = 6, quiet = 4;
                canvas.width = canvas.height = (count + quiet * 2) * size;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#000';
                for (let row = 0; row < count; row++) {
                    for (let col = 0; col < count; col++) {
                        if (qr.isDark(row, col)) ctx.fillRect((col + quiet) * size, (row + quiet) * size, size, size);
                    }
                }
                canvas.dataset.rendered = '1';
                canvas.hidden = false;
            } catch {
                const feedback = section.querySelector('[data-staff-payment-feedback]');
                if (feedback) feedback.textContent = 'QR unavailable. Open or copy the payment link instead.';
            }
        });
    }

    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-staff-payment-copy]');
        if (!button) return;
        const section = button.closest('[data-staff-payment]');
        const input = section.querySelector('[data-staff-payment-link]');
        const feedback = section.querySelector('[data-staff-payment-feedback]');
        try {
            await navigator.clipboard.writeText(input.value);
            feedback.textContent = 'Payment link copied.';
            if (window.PickleToast) window.PickleToast('Payment link copied.', 'success');
        } catch {
            input.focus();
            input.select();
            feedback.textContent = 'Payment link selected. Copy it manually.';
        }
    });
    window.PickleStaffPayment = initialize;
    initialize();
    window.setInterval(() => document.querySelectorAll('[data-staff-payment]').forEach(update), 1000);
})();
