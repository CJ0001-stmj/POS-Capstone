// Restock request sub-module — create requests, and keep progress bars
// honest without a full page reload. Vendor-facing only: supplier and
// inventory side move the stage along, no internal review queue here.

// ---- Action navigator (tabs) ----
document.querySelectorAll('.restock-nav-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        const tab = btn.dataset.tab;
        document.querySelectorAll('.restock-nav-btn').forEach((b) => {
            b.classList.toggle('active', b === btn);
            b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
        });
        document.querySelectorAll('.restock-tab-panel').forEach((panel) => {
            panel.hidden = panel.id !== `tab-${tab}`;
        });
    });
});

// ---- Category tabs ----
document.querySelectorAll('.restock-category-tab-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        const category = btn.dataset.category;
        document.querySelectorAll('.restock-category-tab-btn').forEach((b) => {
            b.classList.toggle('active', b === btn);
            b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
        });
        document.querySelectorAll('.restock-category-panel').forEach((panel) => {
            panel.classList.toggle('active', panel.id === `category-${category}`);
        });
    });
});

// ---- Batch card collapsible toggle (each submission collapsed to its
// summary + progress bar by default, click to see item breakdown) ----
document.querySelectorAll('.restock-batch-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
        const items = btn.nextElementSibling;
        if (items) items.classList.toggle('collapsed');
        btn.classList.toggle('collapsed');
    });
});

const RESTOCK_STAGES = ['requested', 'reviewed', 'sent_to_supplier', 'delivered'];
const RESTOCK_LABELS = {
    requested: 'Requested',
    reviewed: 'Reviewed',
    sent_to_supplier: 'Sent to Supplier',
    delivered: 'Delivered',
    declined: 'Declined',
};

function buildProgressBarHtml(stage) {
    if (stage === 'declined') {
        return '<div class="restock-progress declined"><i class="fa-solid fa-circle-xmark"></i> Declined</div>';
    }
    const current = RESTOCK_STAGES.indexOf(stage);
    let html = '<div class="restock-progress" role="progressbar" aria-valuenow="' + current
             + '" aria-valuemin="0" aria-valuemax="' + (RESTOCK_STAGES.length - 1) + '">';
    RESTOCK_STAGES.forEach((key, i) => {
        const state = i < current ? 'done' : (i === current ? 'active' : 'pending');
        html += `<div class="restock-step ${state}"><span class="restock-dot"></span><span class="restock-step-label">${RESTOCK_LABELS[key]}</span></div>`;
        if (i < RESTOCK_STAGES.length - 1) {
            html += `<span class="restock-line ${i < current ? 'filled' : ''}"></span>`;
        }
    });
    html += '</div>';
    return html;
}

const restockCsrf = document.getElementById('restockBulkForm')?.dataset.csrf || '';

async function postAction(body) {
    const params = new URLSearchParams({ ...body, csrf_token: restockCsrf });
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

// ---- Bulk create: tick any number of low-stock cards, set a quantity on
// each, submit them all in one request instead of one form per product. ----
const bulkForm  = document.getElementById('restockBulkForm');
const bulkBar   = document.getElementById('restockBulkBar');
const bulkCount = document.getElementById('restockBulkCount');
const bulkBtn   = document.getElementById('restockBulkSubmit');

function updateBulkBar() {
    if (!bulkBar) return;
    const checked = document.querySelectorAll('.restock-item-check:checked');
    bulkCount.textContent = checked.length === 1 ? '1 selected' : `${checked.length} selected`;
    bulkBtn.disabled = checked.length === 0;
}

document.querySelectorAll('.restock-item-check').forEach((check) => {
    check.addEventListener('change', () => {
        const card = check.closest('.restock-selectable');
        const qtyInput = card?.querySelector('.restock-item-qty');
        if (qtyInput) {
            qtyInput.disabled = !check.checked;
            if (check.checked) qtyInput.focus();
        }
        updateBulkBar();
    });
});

const restockConfirmOverlay = document.getElementById('restockConfirmOverlay');
const restockConfirmItems   = document.getElementById('restockConfirmItems');
const restockConfirmTotal   = document.getElementById('restockConfirmTotalQty');
const restockConfirmSubmit  = document.getElementById('restockConfirmSubmit');
const restockConfirmCancel  = document.getElementById('restockConfirmCancel');
let pendingRestockItems = [];

function collectSelectedItems() {
    const items = [];
    document.querySelectorAll('.restock-selectable').forEach((card) => {
        const check = card.querySelector('.restock-item-check');
        const qtyInput = card.querySelector('.restock-item-qty');
        if (check?.checked) {
            const quantity = parseInt(qtyInput?.value, 10);
            if (quantity > 0) {
                const name = card.querySelector('.restock-product-name strong')?.textContent || 'Product';
                items.push({ product_id: card.dataset.productId, quantity, name });
            }
        }
    });
    return items;
}

function openRestockConfirm(items) {
    pendingRestockItems = items;
    restockConfirmItems.innerHTML = items.map((it) => `
        <div class="m-row">
            <span class="m-name">${it.name}</span>
            <span class="m-qty">Qty ${it.quantity}</span>
        </div>
    `).join('');
    restockConfirmTotal.textContent = items.reduce((sum, it) => sum + it.quantity, 0);
    restockConfirmOverlay.classList.add('show');
}

function closeRestockConfirm() {
    restockConfirmOverlay.classList.remove('show');
    pendingRestockItems = [];
}

restockConfirmCancel?.addEventListener('click', closeRestockConfirm);
restockConfirmOverlay?.addEventListener('click', (e) => {
    if (e.target === restockConfirmOverlay) closeRestockConfirm();
});

restockConfirmSubmit?.addEventListener('click', async () => {
    if (pendingRestockItems.length === 0) return;
    restockConfirmSubmit.disabled = true;
    const data = await postAction({
        action: 'create_bulk',
        items: JSON.stringify(pendingRestockItems.map(({ product_id, quantity }) => ({ product_id, quantity }))),
    });
    restockConfirmSubmit.disabled = false;
    if (!data) return;

    // Simplest correct way to reflect all the new rows everywhere they
    // need to show up (my list, notification badges).
    window.location.reload();
});

if (bulkForm) {
    bulkForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const items = collectSelectedItems();
        if (items.length === 0) {
            alert('Set a quantity for at least one selected product.');
            return;
        }
        openRestockConfirm(items);
    });
}

// ---- Auto-refresh "my requests" every 30s so a requester sees stage
// changes made by reviewers without needing to refresh the page. Rebuilds
// each batch's single top bar plus each item's stage badge underneath.
// Also shows requester email/role if admin viewing cashier-filed requests.
const STAGE_STEP_MAP = { requested: 0, reviewed: 1, sent_to_supplier: 2, delivered: 3 };

function batchOverallStage(items) {
    const active = items.filter((it) => it.stage !== 'declined').map((it) => STAGE_STEP_MAP[it.stage] ?? 0);
    if (active.length === 0) return 'declined';
    const minStep = Math.min(...active);
    return Object.keys(STAGE_STEP_MAP).find((k) => STAGE_STEP_MAP[k] === minStep) || 'requested';
}

async function refreshMyRequests() {
    const list = document.getElementById('myRequestsList');
    if (!list) return;
    try {
        const res = await fetch('/pr/restock-status.php', { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok) return;

        // Group the flat list back into batches, same rule as the PHP side.
        const byBatch = {};
        data.requests.forEach((r) => {
            const key = r.batch_id || `legacy-${r.id}`;
            (byBatch[key] = byBatch[key] || []).push(r);
        });

        Object.entries(byBatch).forEach(([batchId, items]) => {
            const card = list.querySelector(`[data-batch-id="${batchId}"]`);
            if (!card) return; // new batch since last load — next full page load will pick it up

            const bar = card.querySelector('.restock-batch-header > .restock-progress');
            if (bar) bar.outerHTML = buildProgressBarHtml(batchOverallStage(items));

            // Update requester badge if viewing cashier-filed request as admin
            const first = items[0];
            if (first.email && first.role) {
                const batchMeta = card.querySelector('.restock-batch-meta');
                if (batchMeta) {
                    let requesterSpan = batchMeta.querySelector('.restock-batch-requester');
                    if (!requesterSpan) {
                        requesterSpan = document.createElement('span');
                        requesterSpan.className = 'restock-batch-requester';
                        batchMeta.appendChild(requesterSpan);
                    }
                    requesterSpan.textContent = `Filed by ${first.email.split('@')[0]} (${first.role})`;
                }
            }

            items.forEach((it) => {
                const row = card.querySelector(`.restock-batch-item[data-request-id="${it.id}"]`);
                if (!row) return;
                if (row.dataset.stage === it.stage) return; // unchanged, skip
                row.dataset.stage = it.stage;
                const badge = row.querySelector('.restock-stage-badge');
                if (badge) {
                    badge.className = `restock-stage-badge stage-${it.stage}`;
                    badge.textContent = RESTOCK_LABELS[it.stage] || it.stage;
                }
            });
        });
    } catch (err) {
        console.error('Restock status refresh failed:', err);
    }
}
setInterval(refreshMyRequests, 30000);