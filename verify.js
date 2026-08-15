const otpForm = document.getElementById('otpForm');
const otpError = document.getElementById('otpError');
const verifyBtn = document.getElementById('verifyBtn');
const resendBtn = document.getElementById('resendBtn');
const digits = Array.from(document.querySelectorAll('.otp-digit'));

// Auto-advance between the 6 boxes, digits only.
digits.forEach((input, i) => {
    input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '').slice(0, 1);
        if (input.value && i < digits.length - 1) digits[i + 1].focus();
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !input.value && i > 0) digits[i - 1].focus();
    });
    input.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
        text.split('').forEach((ch, idx) => { if (digits[idx]) digits[idx].value = ch; });
        digits[Math.min(text.length, digits.length) - 1]?.focus();
    });
});
digits[0]?.focus();

function getCode() {
    return digits.map(d => d.value).join('');
}

otpForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    otpError.textContent = '';
    const code = getCode();
    if (code.length !== 6) {
        otpError.textContent = 'Enter all 6 digits.';
        return;
    }

    const original = verifyBtn.textContent;
    verifyBtn.textContent = 'VERIFYING...';
    verifyBtn.disabled = true;

    try {
        const res = await fetch('verify_otp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ code }),
        });
        const data = await res.json();
        verifyBtn.textContent = original;
        verifyBtn.disabled = false;

        if (!res.ok || !data.ok) {
            otpError.textContent = data.message || 'Verification failed.';
            digits.forEach(d => d.value = '');
            digits[0].focus();
            if (data.redirect) setTimeout(() => window.location.href = data.redirect, 1500);
            return;
        }

        window.location.href = data.redirect || 'dashboard.php';
    } catch (err) {
        verifyBtn.textContent = original;
        verifyBtn.disabled = false;
        otpError.textContent = "Couldn't reach the server. Try again.";
        console.error('OTP verify failed:', err);
    }
});

let cooldown = 0;
function tickResend() {
    if (cooldown <= 0) {
        resendBtn.disabled = false;
        resendBtn.textContent = 'Resend code';
        return;
    }
    resendBtn.disabled = true;
    resendBtn.textContent = `Resend code (${cooldown}s)`;
    cooldown -= 1;
    setTimeout(tickResend, 1000);
}

resendBtn.addEventListener('click', async () => {
    otpError.textContent = '';
    resendBtn.disabled = true;
    try {
        const res = await fetch('resend_otp.php', { method: 'POST' });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            otpError.textContent = data.message || 'Could not resend code.';
            resendBtn.disabled = false;
            return;
        }
        cooldown = 30;
        tickResend();
    } catch (err) {
        otpError.textContent = "Couldn't reach the server.";
        resendBtn.disabled = false;
        console.error('Resend failed:', err);
    }
});
