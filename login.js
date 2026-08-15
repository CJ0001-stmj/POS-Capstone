const loginForm = document.getElementById('loginForm');
const togglePassword = document.getElementById('togglePassword');
const eyeIcon = document.getElementById('eyeIcon');
const passwordField = document.getElementById('password');

// Toggle password visibility
togglePassword.addEventListener('click', () => {
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        passwordField.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
});

// Contact Admin (guarded — element not always on page, don't let a
// missing node kill the rest of the script and break form submit)
const contactAdminBtn = document.getElementById('contactAdmin');
if (contactAdminBtn) {
    contactAdminBtn.addEventListener('click', (e) => {
        e.preventDefault();
        alert("📧 Contact Administrator:\n\nEmail: admin@ramyumstore.com\nPhone: (555) 123-4567");
    });
}

// Backend endpoint (same-origin PHP server, e.g. via XAMPP/php -S)
const LOGIN_API_URL = 'login.php';

// Login Handler
loginForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value.trim();
    const loginBtn = document.getElementById('loginBtn');
    const originalBtn = loginBtn.innerHTML;

    // Simple client-side validation (server re-checks and audits regardless)
    if (!email.includes('@')) {
        alert("Please enter a valid email address.");
        return;
    }
    if (password.length < 3) {
        alert("Password must be at least 3 characters.");
        return;
    }

    loginBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2 color-red"></span>LOGGING IN...`;
    loginBtn.disabled = true;

    try {
        const response = await fetch(LOGIN_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password }),
        });
        const data = await response.json();

        loginBtn.innerHTML = originalBtn;
        loginBtn.disabled = false;

        if (!response.ok || !data.ok) {
            alert(`⚠️ ${data.message || 'Login failed. Please try again.'}`);
            return;
        }

        if (data.needs_otp) {
            // Password stage passed — open the OTP modal in place, no page jump.
            loginBtn.disabled = false;
            openOtpModal();
            return;
        }

        createConfetti();
        setTimeout(() => {
            window.location.href = data.redirect || 'dashboard.php';
        }, 900);
    } catch (err) {
        loginBtn.innerHTML = originalBtn;
        loginBtn.disabled = false;
        alert("⚠️ Couldn't reach the login server. Please try again.");
        console.error('Login request failed:', err);
    }
});

function createConfetti() {
    for (let i = 0; i < 80; i++) {
        setTimeout(() => {
            const confetti = document.createElement('div');
            confetti.textContent = ['🍜', '🥢', '🍣', '🥟'][Math.floor(Math.random() * 4)];
            confetti.style.position = 'fixed';
            confetti.style.left = Math.random() * 100 + 'vw';
            confetti.style.top = '-50px';
            confetti.style.fontSize = '2rem';
            confetti.style.zIndex = '9999';
            confetti.style.transition = 'all 3s';
            document.body.appendChild(confetti);
            
            setTimeout(() => {
                confetti.style.transform = `translateY(${window.innerHeight + 100}px) rotate(${Math.random() * 800}deg)`;
                confetti.style.opacity = '0';
            }, 50);
            
            setTimeout(() => confetti.remove(), 3500);
        }, i * 30);
    }
}

// ===================== OTP MODAL =====================
// Built here so no other page/markup needs to change — just this JS + login.css.

let otpModalEl = null;
let otpResendCooldown = 0;

function buildOtpModal() {
    if (otpModalEl) return otpModalEl;

    const overlay = document.createElement('div');
    overlay.id = 'otpModalOverlay';
    overlay.className = 'otp-modal-overlay';
    overlay.innerHTML = `
      <div class="otp-modal-card">
        <h2>Enter Verification Code</h2>
        <p>We emailed you a 6-digit code. It expires in 5 minutes.</p>
        <div class="otp-modal-error" id="otpModalError"></div>
        <form id="otpModalForm">
          <div class="otp-modal-inputs" id="otpModalInputs">
            <input type="text" inputmode="numeric" maxlength="1" class="otp-modal-digit">
            <input type="text" inputmode="numeric" maxlength="1" class="otp-modal-digit">
            <input type="text" inputmode="numeric" maxlength="1" class="otp-modal-digit">
            <input type="text" inputmode="numeric" maxlength="1" class="otp-modal-digit">
            <input type="text" inputmode="numeric" maxlength="1" class="otp-modal-digit">
            <input type="text" inputmode="numeric" maxlength="1" class="otp-modal-digit">
          </div>
          <button type="submit" class="btn-login2 otp-modal-verify" id="otpModalVerifyBtn">
          VERIFY
          <div class=logd2><div>
          </button>
        </form>
        <div class="otp-modal-actions">
          <button type="button" class="otp-modal-link" id="otpModalResendBtn">Resend code</button>
          <button type="button" class="otp-modal-link" id="otpModalCancelBtn">Cancel</button>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);
    otpModalEl = overlay;
    wireOtpModal(overlay);
    return overlay;
}

function wireOtpModal(overlay) {
    const form = overlay.querySelector('#otpModalForm');
    const errorEl = overlay.querySelector('#otpModalError');
    const verifyBtn = overlay.querySelector('#otpModalVerifyBtn');
    const resendBtn = overlay.querySelector('#otpModalResendBtn');
    const cancelBtn = overlay.querySelector('#otpModalCancelBtn');
    const digits = Array.from(overlay.querySelectorAll('.otp-modal-digit'));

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

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorEl.textContent = '';
        const code = digits.map(d => d.value).join('');
        if (code.length !== 6) {
            errorEl.textContent = 'Enter all 6 digits.';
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
                errorEl.textContent = data.message || 'Verification failed.';
                digits.forEach(d => d.value = '');
                digits[0].focus();
                if (data.redirect) setTimeout(() => window.location.href = data.redirect, 1500);
                return;
            }

            // Verified — close modal, keep the same confetti + redirect flow as a normal login.
            closeOtpModal();
            createConfetti();
            setTimeout(() => {
                window.location.href = data.redirect || 'dashboard.php';
            }, 900);
        } catch (err) {
            verifyBtn.textContent = original;
            verifyBtn.disabled = false;
            errorEl.textContent = "Couldn't reach the server. Try again.";
            console.error('OTP verify failed:', err);
        }
    });

    resendBtn.addEventListener('click', async () => {
        if (otpResendCooldown > 0) return;
        errorEl.textContent = '';
        resendBtn.disabled = true;
        try {
            const res = await fetch('resend_otp.php', { method: 'POST' });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                errorEl.textContent = data.message || 'Could not resend code.';
                resendBtn.disabled = false;
                return;
            }
            otpResendCooldown = 30;
            tickOtpResend(resendBtn);
        } catch (err) {
            errorEl.textContent = "Couldn't reach the server.";
            resendBtn.disabled = false;
            console.error('Resend failed:', err);
        }
    });

    cancelBtn.addEventListener('click', () => closeOtpModal());
}

function tickOtpResend(resendBtn) {
    if (otpResendCooldown <= 0) {
        resendBtn.disabled = false;
        resendBtn.textContent = 'Resend code';
        return;
    }
    resendBtn.disabled = true;
    resendBtn.textContent = `Resend code (${otpResendCooldown}s)`;
    otpResendCooldown -= 1;
    setTimeout(() => tickOtpResend(resendBtn), 1000);
}

function openOtpModal() {
    const overlay = buildOtpModal();
    overlay.classList.add('open');
    overlay.querySelector('.otp-modal-digit').focus();
}

function closeOtpModal() {
    if (otpModalEl) otpModalEl.classList.remove('open');
}