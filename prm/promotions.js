// ============ RAM-YUM Promotions page ============

// ---------- scope toggle: show product picker only for scope=product ----------
const scopeSelect = document.getElementById('scopeSelect');
const productPickerWrap = document.getElementById('productPickerWrap');

function syncScopeVisibility() {
    productPickerWrap.style.display = scopeSelect.value === 'product' ? 'block' : 'none';
}
scopeSelect?.addEventListener('change', syncScopeVisibility);
syncScopeVisibility();

// ---------- reason toggle: near_expiration auto-filters the product picker ----------
const reasonSelect = document.getElementById('reasonSelect');

function applyProductVisibility() {
    const term = productPickerSearch ? productPickerSearch.value.trim().toLowerCase() : '';
    const nearOnly = reasonSelect?.value === 'near_expiration';
    document.querySelectorAll('.promo-product-option').forEach(opt => {
        const matchesSearch = !term || opt.dataset.name.includes(term);
        const matchesReason = !nearOnly || opt.dataset.nearExpiration === '1';
        const show = matchesSearch && matchesReason;
        opt.style.display = show ? 'flex' : 'none';
        // Near-expiration mode: uncheck anything hidden by the filter so a
        // stale checked box from a prior pick can't sneak into the submit.
        if (nearOnly && !matchesReason) {
            opt.querySelector('input[type="checkbox"]').checked = false;
        }
    });
}

reasonSelect?.addEventListener('change', () => {
    if (reasonSelect.value === 'near_expiration') {
        scopeSelect.value = 'product';
        syncScopeVisibility();
    }
    applyProductVisibility();
});

// ---------- product picker filter ----------
const productPickerSearch = document.getElementById('productPickerSearch');
productPickerSearch?.addEventListener('input', applyProductVisibility);

// ---------- run AI seasonal/clearance scan ----------
const runAiScanBtn = document.getElementById('runAiScanBtn');
const aiScanResult = document.getElementById('aiScanResult');

async function runAiScan(force = false) {
    runAiScanBtn.disabled = true;
    runAiScanBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Scanning events…';

    try {
        const res = await fetch('promotions_api.php?action=ai_scan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ force }),
        });
        const data = await res.json();

        if (!res.ok || !data.ok) {
            aiScanResult.className = 'promo-scan-result promo-scan-error';
            if (data.cooldown) {
                aiScanResult.innerHTML = `${data.message} <a href="#" id="aiScanForceLink">Scan anyway</a>`;
                aiScanResult.style.display = 'block';
                document.getElementById('aiScanForceLink')?.addEventListener('click', (e) => {
                    e.preventDefault();
                    runAiScan(true);
                });
            } else {
                aiScanResult.textContent = data.message || 'AI scan failed. Please try again.';
                aiScanResult.style.display = 'block';
            }
            return;
        }

        const s = data.summary;
        const lines = [];
        if (s.note) lines.push(s.note);
        if (s.created) lines.push(`${s.created} deal${s.created === 1 ? '' : 's'} created`);
        if (s.skipped) lines.push(`${s.skipped} unmatched product name${s.skipped === 1 ? '' : 's'} skipped`);
        if (s.skipped_ungrounded) lines.push(`${s.skipped_ungrounded} product${s.skipped_ungrounded === 1 ? '' : 's'} without sales data skipped`);
        aiScanResult.className = 'promo-scan-result promo-scan-ok';
        aiScanResult.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + (lines.join(' · ') || 'Scan complete — nothing new to suggest.');
        aiScanResult.style.display = 'block';

        setTimeout(() => window.location.reload(), 5000);
    } catch (err) {
        aiScanResult.className = 'promo-scan-result promo-scan-error';
        aiScanResult.textContent = "Couldn't reach the server. Please try again.";
        aiScanResult.style.display = 'block';
        console.error('AI promo scan failed:', err);
    } finally {
        runAiScanBtn.disabled = false;
        runAiScanBtn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> Run AI Seasonal Scan';
    }
}

runAiScanBtn?.addEventListener('click', () => runAiScan(false));