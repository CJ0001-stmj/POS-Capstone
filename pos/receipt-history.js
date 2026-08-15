// ============ Receipt History: expandable receipt detail rows ============
function toggleReceiptRow(row) {
    const targetId = row.getAttribute('data-target');
    const detailRow = document.getElementById(targetId);
    if (!detailRow) return;

    const isOpen = detailRow.style.display !== 'none';
    detailRow.style.display = isOpen ? 'none' : 'table-row';
    row.classList.toggle('receipt-row-open', !isOpen);
}

document.querySelectorAll('.receipt-row').forEach((row) => {
    row.addEventListener('click', () => toggleReceiptRow(row));
});

// Landed here via a "View in Receipt History" link right after checkout —
// open that specific receipt automatically and scroll it into view.
if (window.RAMYUM_AUTO_OPEN_RECEIPT) {
    const match = document.querySelector(`.receipt-row[data-receipt="${CSS.escape(window.RAMYUM_AUTO_OPEN_RECEIPT)}"]`);
    if (match) {
        toggleReceiptRow(match);
        match.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

// ============ Void Receipt ============
const voidOverlay   = document.getElementById('voidModalOverlay');
const voidReceiptNo = document.getElementById('voidModalReceiptNo');
const voidSelect     = document.getElementById('voidReasonSelect');
const voidTextarea   = document.getElementById('voidReasonInput');
const voidError      = document.getElementById('voidModalError');
const voidConfirmBtn = document.getElementById('voidModalConfirm');
let voidTargetSaleId = null;
let voidTargetBtn    = null;

// Supervisor approval — cashiers only (data-requires-supervisor="1" on
// the void-btn). Verified against a manager/admin's own password via
// supervisor-verify.php, without touching the cashier's own session.
const supervisorOverlay   = document.getElementById('supervisorModalOverlay');
const supervisorPassword  = document.getElementById('supervisorPasswordInput');
const supervisorError     = document.getElementById('supervisorModalError');
const supervisorConfirmBtn = document.getElementById('supervisorModalConfirm');
let approvedBy = null; // { id, name } once a supervisor has confirmed for this void

function openVoidModal(btn) {
    voidTargetSaleId = btn.dataset.saleId;
    voidTargetBtn = btn;
    voidReceiptNo.textContent = btn.dataset.receipt;
    voidSelect.value = 'Customer canceled order';
    voidTextarea.value = '';
    voidError.style.display = 'none';
    voidOverlay.classList.add('show');
}
function closeVoidModal() {
    voidOverlay.classList.remove('show');
    voidTargetSaleId = null;
    voidTargetBtn = null;
    approvedBy = null;
}

function openSupervisorModal() {
    supervisorPassword.value = '';
    supervisorError.style.display = 'none';
    supervisorOverlay.classList.add('show');
}
function closeSupervisorModal() {
    supervisorOverlay.classList.remove('show');
    // Approval was cancelled — don't leave a pending void hanging.
    voidTargetSaleId = null;
    voidTargetBtn = null;
}

document.querySelectorAll('.void-btn').forEach((btn) => {
    btn.addEventListener('click', (e) => {
        e.stopPropagation(); // don't also collapse/expand the receipt row
        voidTargetSaleId = btn.dataset.saleId;
        voidTargetBtn = btn;
        if (btn.dataset.requiresSupervisor === '1') {
            openSupervisorModal();
        } else {
            openVoidModal(btn);
        }
    });
});

document.getElementById('supervisorModalCancel').addEventListener('click', closeSupervisorModal);
supervisorOverlay.addEventListener('click', (e) => {
    if (e.target === supervisorOverlay) closeSupervisorModal();
});

supervisorConfirmBtn.addEventListener('click', async () => {
    const password = supervisorPassword.value;
    if (!password) {
        supervisorError.textContent = 'Enter the manager/admin password.';
        supervisorError.style.display = 'block';
        return;
    }

    supervisorConfirmBtn.disabled = true;
    supervisorConfirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking…';

    try {
        const res = await fetch('supervisor-verify.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ password }),
        });
        const data = await res.json();

        if (!data.ok) {
            supervisorError.textContent = data.error || 'Could not verify those credentials.';
            supervisorError.style.display = 'block';
            supervisorConfirmBtn.disabled = false;
            supervisorConfirmBtn.innerHTML = '<i class="fa-solid fa-check"></i> Approve';
            return;
        }

        approvedBy = { id: data.approver_id, username: data.approver_username };
        supervisorOverlay.classList.remove('show');
        supervisorConfirmBtn.disabled = false;
        supervisorConfirmBtn.innerHTML = '<i class="fa-solid fa-check"></i> Approve';
        openVoidModal(voidTargetBtn);
    } catch (err) {
        supervisorError.textContent = 'Network error — please try again.';
        supervisorError.style.display = 'block';
        supervisorConfirmBtn.disabled = false;
        supervisorConfirmBtn.innerHTML = '<i class="fa-solid fa-check"></i> Approve';
    }
});

document.getElementById('voidModalCancel').addEventListener('click', closeVoidModal);
voidOverlay.addEventListener('click', (e) => {
    if (e.target === voidOverlay) closeVoidModal();
});

voidConfirmBtn.addEventListener('click', async () => {
    const reason = voidSelect.value === 'other'
        ? voidTextarea.value.trim()
        : (voidTextarea.value.trim() ? `${voidSelect.value} — ${voidTextarea.value.trim()}` : voidSelect.value);

    if (!reason) {
        voidError.textContent = 'Please enter a reason.';
        voidError.style.display = 'block';
        return;
    }

    voidConfirmBtn.disabled = true;
    voidConfirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Voiding…';

    try {
        const body = { sale_id: voidTargetSaleId, reason };
        if (approvedBy) body.approved_by_id = approvedBy.id;

        const res = await fetch('void-sale.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        });
        const data = await res.json();

        if (!data.ok) {
            voidError.textContent = data.message || 'Could not void this receipt.';
            voidError.style.display = 'block';
            voidConfirmBtn.disabled = false;
            voidConfirmBtn.innerHTML = '<i class="fa-solid fa-ban"></i> Void It';
            return;
        }

        closeVoidModal();
        // Simplest reliable way to reflect the new status + restored
        // stock everywhere (row badge, void note, dash totals if any) —
        // reload back to the same filtered view.
        window.location.reload();
    } catch (err) {
        voidError.textContent = 'Network error — please try again.';
        voidError.style.display = 'block';
        voidConfirmBtn.disabled = false;
        voidConfirmBtn.innerHTML = '<i class="fa-solid fa-ban"></i> Void It';
    }
});

// ============ Recreate in POS ============
// Hands the receipt's line items off to pos.php using the same
// sessionStorage handoff pos.js already reads for orders coming from
// Orders & Reservations, so a voided/changed sale can be rung up fresh
// with a brand-new receipt number.
document.querySelectorAll('.recreate-btn').forEach((btn) => {
    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        let items = [];
        try {
            items = JSON.parse(btn.dataset.items || '[]');
        } catch (err) {
            items = [];
        }
        if (!items.length) {
            alert('No items on this receipt to recreate.');
            return;
        }
        const originalSaleId = btn.dataset.saleId;
        sessionStorage.setItem('ramyum_pos_handoff', JSON.stringify({ items, original_sale_id: originalSaleId }));
        window.location.href = 'pos.php';
    });
});