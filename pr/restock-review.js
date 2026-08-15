// Restock Review Queue — advance/decline buttons post to restock-actions.php.
const queueList = document.getElementById('reviewQueueList');
const csrfToken = queueList?.dataset.csrf || '';

async function postAction(body) {
    const params = new URLSearchParams({ ...body, csrf_token: csrfToken });
    const res = await fetch('/pr/restock-actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
        body: params,
    });
    let data;
    try { data = await res.json(); } catch { data = { ok: false, error: 'Bad response from server.' }; }
    if (!res.ok || !data.ok) {
        alert(data.error || 'Something went wrong.');
        return null;
    }
    return data;
}

if (queueList) {
    queueList.addEventListener('click', async (e) => {
        const advanceBtn = e.target.closest('.btn-advance');
        const declineBtn = e.target.closest('.btn-decline');
        if (!advanceBtn && !declineBtn) return;

        const row = e.target.closest('.restock-request-row');
        const requestId = row?.dataset.requestId;
        if (!requestId) return;

        if (advanceBtn) {
            const toStage = advanceBtn.dataset.toStage;
            const body = { action: 'advance', request_id: requestId, to_stage: toStage };
            if (toStage === 'delivered') {
                const qtyInput = row.querySelector('.restock-qty-received');
                const qty = parseInt(qtyInput?.value, 10);
                if (qty > 0) body.quantity_received = qty;
            }
            advanceBtn.disabled = true;
            const data = await postAction(body);
            advanceBtn.disabled = false;
            if (!data) return;
        }

        if (declineBtn) {
            const reason = prompt('Reason for declining (optional):') || '';
            declineBtn.disabled = true;
            const data = await postAction({ action: 'decline', request_id: requestId, reason });
            declineBtn.disabled = false;
            if (!data) return;
        }

        // Row's stage changed server-side — simplest correct refresh.
        window.location.reload();
    });
}
