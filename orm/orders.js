// ============ RAM-YUM Orders & Reservations — receivables queue ============
// Orders and reservations are created elsewhere (not this page). This
// page only lists what's pending and lets staff process it:
//   - "Process" -> collect cash, settle it, print a receipt.
//   - "Cancel"  -> restore stock, mark it cancelled.

function formatPeso(n) {
    const num = Number(n) || 0;
    return '₱' + num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

// Prices are VAT-inclusive throughout the store (same rule
// customer-shop.js previews at checkout), so the total after discount
// is split back into net sale + VAT for display - nothing here changes
// what's actually charged.
const VAT_RATE = 0.12;
function splitVat(total) {
    const t = Number(total) || 0;
    const net = t / (1 + VAT_RATE);
    return { net, vat: t - net };
}

// ---------- tab switching ----------
const queueTabToggle = document.getElementById('queueTabToggle');
const panes = {
    orders: document.getElementById('pane-orders'),
    reservations: document.getElementById('pane-reservations'),
    cancelled: document.getElementById('pane-cancelled'),
};

queueTabToggle.addEventListener('click', (e) => {
    const btn = e.target.closest('.type-btn');
    if (!btn) return;
    const tab = btn.dataset.tab;

    queueTabToggle.querySelectorAll('.type-btn').forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle('active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    Object.entries(panes).forEach(([name, pane]) => {
        if (pane) pane.style.display = name === tab ? '' : 'none';
    });
});

// ---------- product preview modal ----------
const viewOverlay = document.getElementById('viewOverlay');
const viewRefLabel = document.getElementById('viewRefLabel');
const viewItemsBody = document.getElementById('viewItemsBody');
const viewSubtotalDisplay = document.getElementById('viewSubtotalDisplay');
const viewDiscountRow = document.getElementById('viewDiscountRow');
const viewDiscountDisplay = document.getElementById('viewDiscountDisplay');
const viewPromoLabel = document.getElementById('viewPromoLabel');
const viewNetDisplay = document.getElementById('viewNetDisplay');
const viewVatDisplay = document.getElementById('viewVatDisplay');
const viewTotalDisplay = document.getElementById('viewTotalDisplay');
const viewCloseBtn = document.getElementById('viewCloseBtn');
const viewCustomerInfo = document.getElementById('viewCustomerInfo');

function openViewModal(row) {
    const items = JSON.parse(row.dataset.items || '[]');
    const discount = Number(row.dataset.discount) || 0;
    const promo = row.dataset.promotion || '';

    viewRefLabel.textContent = row.dataset.ref ? `— ${row.dataset.ref}` : '';

    const custRows = [
        ['Name', row.dataset.customer],
        ['Contact', row.dataset.contact],
        ['Email', row.dataset.email],
        ['Notes', row.dataset.notes],
    ].filter(([, v]) => v);
    viewCustomerInfo.innerHTML = custRows.length
        ? custRows.map(([label, val]) => `<div class="r-row"><span>${label}</span><strong>${escapeHtml(val)}</strong></div>`).join('')
        : '<div class="r-row"><span>Customer info</span><strong>—</strong></div>';
    viewItemsBody.innerHTML = items.length
        ? items.map(it => `
            <tr>
                <td>${escapeHtml(it.product_name)}</td>
                <td>${Number(it.quantity)}</td>
                <td>${formatPeso(it.unit_price)}</td>
                <td>${formatPeso(it.line_total)}</td>
            </tr>`).join('')
        : `<tr class="empty-row"><td colspan="4">No product lines found for this.</td></tr>`;

    viewSubtotalDisplay.textContent = formatPeso(row.dataset.subtotal);
    if (discount > 0) {
        viewPromoLabel.textContent = promo ? promo : 'Discount';
        viewDiscountDisplay.textContent = '-' + formatPeso(discount);
        viewDiscountRow.style.display = 'flex';
    } else {
        viewDiscountRow.style.display = 'none';
    }
    viewTotalDisplay.textContent = formatPeso(row.dataset.total);
    const viewVat = splitVat(row.dataset.total);
    viewNetDisplay.textContent = formatPeso(viewVat.net);
    viewVatDisplay.textContent = formatPeso(viewVat.vat);
    viewOverlay.classList.add('show');
}
viewCloseBtn.addEventListener('click', () => viewOverlay.classList.remove('show'));

// ---------- cash payment modal ----------
const paymentOverlay = document.getElementById('paymentOverlay');
const paymentCustomerInfo = document.getElementById('paymentCustomerInfo');
const paymentSubtotalDisplay = document.getElementById('paymentSubtotalDisplay');
const paymentDiscountRow = document.getElementById('paymentDiscountRow');
const paymentDiscountDisplay = document.getElementById('paymentDiscountDisplay');
const paymentPromoLabel = document.getElementById('paymentPromoLabel');
const paymentNetDisplay = document.getElementById('paymentNetDisplay');
const paymentVatDisplay = document.getElementById('paymentVatDisplay');
const paymentTotalDisplay = document.getElementById('paymentTotalDisplay');
const amountReceivedEl = document.getElementById('amountReceived');
const changeDueDisplay = document.getElementById('changeDueDisplay');
const paymentShortNote = document.getElementById('paymentShortNote');
const paymentBack = document.getElementById('paymentBack');
const paymentConfirm = document.getElementById('paymentConfirm');

const loadingOverlay = document.getElementById('loadingOverlay');
const loadingLabel = document.getElementById('loadingLabel');
const orderReceiptOverlay = document.getElementById('orderReceiptOverlay');
const orderReceiptPaper = document.getElementById('orderReceiptPaper');

let activeRow = null; // the .queue-row currently being processed
let activeTotal = 0;
let lastSale = null; // most recently completed sale, for the download button

function syncPaymentState() {
    const received = Number(amountReceivedEl.value) || 0;
    const change = Math.round((received - activeTotal) * 100) / 100;
    const short = received < activeTotal;

    changeDueDisplay.textContent = formatPeso(Math.max(0, change));
    paymentShortNote.style.display = (amountReceivedEl.value !== '' && short) ? 'block' : 'none';
    paymentConfirm.disabled = received <= 0 || short;
}
amountReceivedEl.addEventListener('input', syncPaymentState);

function openPaymentModal(row) {
    activeRow = row;
    activeTotal = Number(row.dataset.total) || 0;
    const discount = Number(row.dataset.discount) || 0;
    const promo = row.dataset.promotion || '';

    const custRows = [
        ['Name', row.dataset.customer],
        ['Contact', row.dataset.contact],
        ['Email', row.dataset.email],
        ['Notes', row.dataset.notes],
    ].filter(([, v]) => v);
    paymentCustomerInfo.innerHTML = custRows.length
        ? custRows.map(([label, val]) => `<div class="r-row"><span>${label}</span><strong>${escapeHtml(val)}</strong></div>`).join('')
        : '<div class="r-row"><span>Customer info</span><strong>—</strong></div>';

    paymentSubtotalDisplay.textContent = formatPeso(row.dataset.subtotal);
    if (discount > 0) {
        paymentPromoLabel.textContent = promo ? promo : 'Discount';
        paymentDiscountDisplay.textContent = '-' + formatPeso(discount);
        paymentDiscountRow.style.display = 'flex';
    } else {
        paymentDiscountRow.style.display = 'none';
    }
    paymentTotalDisplay.textContent = formatPeso(activeTotal);
    const paymentVat = splitVat(activeTotal);
    paymentNetDisplay.textContent = formatPeso(paymentVat.net);
    paymentVatDisplay.textContent = formatPeso(paymentVat.vat);
    amountReceivedEl.value = '';
    paymentShortNote.style.display = 'none';
    syncPaymentState();
    paymentOverlay.classList.add('show');
}

paymentBack.addEventListener('click', () => paymentOverlay.classList.remove('show'));

document.querySelectorAll('.queue-table').forEach((table) => {
    table.addEventListener('click', (e) => {
        const row = e.target.closest('.queue-row');
        if (!row) return;

        if (e.target.closest('.queue-view-btn')) {
            openViewModal(row);
        } else if (e.target.closest('.queue-confirm-btn')) {
            confirmRow(row);
        } else if (e.target.closest('.queue-ready-btn')) {
            readyRow(row);
        } else if (e.target.closest('.queue-process-btn')) {
            openPaymentModal(row);
        } else if (e.target.closest('.queue-cancel-btn')) {
            cancelRow(row);
        }
    });
});

async function callProcessEndpoint(payload) {
    const res = await fetch('orders-process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
    });
    return { ok: res.ok, data: await res.json() };
}

async function confirmRow(row) {
    const confirmBtn = row.querySelector('.queue-confirm-btn');
    if (confirmBtn) confirmBtn.disabled = true;

    try {
        const { ok, data } = await callProcessEndpoint({
            type: row.dataset.type,
            id: row.dataset.id,
            action: 'confirm',
        });
        if (!ok || !data.ok) {
            alert(data.message || 'Could not send that notification.');
            if (confirmBtn) confirmBtn.disabled = false;
            return;
        }

        // No stock/payment change - just flip the badge to "Preparing"
        // and swap the Notify Received button for Notify Ready, so the
        // next action is available immediately without a page reload.
        row.dataset.status = 'preparing';
        const badge = row.querySelector('.status-badge');
        if (badge) {
            badge.textContent = 'Preparing';
            badge.className = 'status-badge status-preparing';
        }
        if (confirmBtn) {
            const readyBtn = document.createElement('button');
            readyBtn.type = 'button';
            readyBtn.className = 'pos-btn-secondary2 queue-ready-btn';
            readyBtn.style.cssText = 'padding:7px 13px; font-size:0.78rem;';
            readyBtn.innerHTML = '<i class="fa-solid fa-box-open"></i> Notify Ready';
            confirmBtn.replaceWith(readyBtn);
        }
    } catch (err) {
        alert("⚠️ Couldn't reach the server. Please try again.");
        if (confirmBtn) confirmBtn.disabled = false;
    }
}

async function readyRow(row) {
    const readyBtn = row.querySelector('.queue-ready-btn');
    if (readyBtn) readyBtn.disabled = true;

    try {
        const { ok, data } = await callProcessEndpoint({
            type: row.dataset.type,
            id: row.dataset.id,
            action: 'ready',
        });
        if (!ok || !data.ok) {
            alert(data.message || 'Could not send that notification.');
            if (readyBtn) readyBtn.disabled = false;
            return;
        }

        row.dataset.status = 'ready';
        const badge = row.querySelector('.status-badge');
        if (badge) {
            badge.textContent = 'Ready';
            badge.className = 'status-badge status-ready';
        }
        readyBtn?.remove();

        // Now safe to collect payment - customer's been told it's ready.
        const processBtn = row.querySelector('.queue-process-btn');
        if (processBtn) {
            processBtn.disabled = false;
            processBtn.removeAttribute('title');
        }
    } catch (err) {
        alert("⚠️ Couldn't reach the server. Please try again.");
        if (readyBtn) readyBtn.disabled = false;
    }
}

async function cancelRow(row) {
    if (!confirm('Cancel this and restore the stock that was set aside for it?')) return;

    row.querySelectorAll('button').forEach((b) => b.disabled = true);
    try {
        const { ok, data } = await callProcessEndpoint({
            type: row.dataset.type,
            id: row.dataset.id,
            action: 'cancel',
        });
        if (!ok || !data.ok) {
            alert(data.message || 'Could not cancel this.');
            row.querySelectorAll('button').forEach((b) => b.disabled = false);
            return;
        }
        removeRowAndUpdateCount(row);
    } catch (err) {
        alert("⚠️ Couldn't reach the server. Please try again.");
        row.querySelectorAll('button').forEach((b) => b.disabled = false);
    }
}

paymentConfirm.addEventListener('click', async () => {
    if (!activeRow) return;
    paymentOverlay.classList.remove('show');
    loadingLabel.textContent = 'Processing payment...';
    loadingOverlay.classList.add('show');

    try {
        const { ok, data } = await callProcessEndpoint({
            type: activeRow.dataset.type,
            id: activeRow.dataset.id,
            action: 'complete',
            amount_received: Number(amountReceivedEl.value) || 0,
        });
        loadingOverlay.classList.remove('show');

        if (!ok || !data.ok) {
            alert(`⚠️ ${data.message || 'Could not process this payment. Please try again.'}`);
            return;
        }

        lastSale = data.sale;
        renderReceipt(data.sale);
        orderReceiptOverlay.classList.add('show');
        removeRowAndUpdateCount(activeRow);
        activeRow = null;
    } catch (err) {
        loadingOverlay.classList.remove('show');
        alert("⚠️ Couldn't reach the server. Please try again.");
    }
});

function removeRowAndUpdateCount(row) {
    const type = row.dataset.type;
    const tab = type === 'order' ? 'orders' : 'reservations';
    const table = row.closest('table');
    row.remove();

    const remaining = table.querySelectorAll('.queue-row').length;
    if (remaining === 0) {
        const cell = type === 'order' ? 6 : 6;
        const tbody = table.querySelector('tbody');
        const emptyRow = document.createElement('tr');
        emptyRow.className = 'empty-row';
        emptyRow.innerHTML = `<td colspan="${cell}">Nothing waiting to be processed right now.</td>`;
        tbody.appendChild(emptyRow);
    }

    const countEl = queueTabToggle.querySelector(`.type-btn[data-tab="${tab}"] .q-count`);
    if (countEl) countEl.textContent = Math.max(0, Number(countEl.textContent) - 1);
}

function renderReceipt(sale) {
    const itemsHtml = sale.items.map(it => `
        <div class="r-line">
            <span>${escapeHtml(it.name)} x${it.quantity}</span>
            <span>${formatPeso(it.line_total)}</span>
        </div>
    `).join('');
    const vat = splitVat(sale.total);

    orderReceiptPaper.innerHTML = `
        <div class="r-center r-title">RAM-YUM STORE</div>
        <div class="r-center">Brixton Street, Barangay 175, Caloocan, 1421 Metro Manila</div>
        <div class="r-center">Official Receipt</div>
        <hr>
        <div class="r-line"><span>Receipt No.</span><span>${escapeHtml(sale.receipt_no)}</span></div>
        <div class="r-line"><span>Date</span><span>${escapeHtml(sale.created_at)}</span></div>
        <div class="r-line"><span>Cashier</span><span>${escapeHtml(sale.cashier_name || sale.cashier_email)}</span></div>
        <hr>
        ${itemsHtml}
        <hr>
        <div class="r-line"><span>Subtotal</span><span>${formatPeso(sale.subtotal)}</span></div>
        ${sale.discount > 0 ? `<div class="r-line"><span>${sale.promotion_name ? escapeHtml(sale.promotion_name) : 'Discount'}</span><span>-${formatPeso(sale.discount)}</span></div>` : ''}
        <div class="r-line"><span>Vatable Sale</span><span>${formatPeso(vat.net)}</span></div>
        <div class="r-line"><span>VAT (12%)</span><span>${formatPeso(vat.vat)}</span></div>
        <div class="r-line r-total"><span>TOTAL</span><span>${formatPeso(sale.total)}</span></div>
        <div class="r-line"><span>Payment (Cash)</span><span>${formatPeso(sale.amount_received)}</span></div>
        <div class="r-line"><span>Change</span><span>${formatPeso(sale.change_due)}</span></div>
        <hr>
        <div class="r-center">Thank you for shopping at RAM-YUM!</div>
    `;
}

document.getElementById('printReceiptBtn').addEventListener('click', () => window.print());
document.getElementById('closeReceiptBtn').addEventListener('click', () => {
    orderReceiptOverlay.classList.remove('show');
});

function buildReceiptText(sale) {
    const lines = [];
    lines.push('RAM-YUM STORE');
    lines.push('Official Receipt');
    lines.push('Brixton Street, Barangay 175, Caloocan, 1421 Metro Manila');
    lines.push('----------------------------------------');
    lines.push(`Receipt No.: ${sale.receipt_no}`);
    lines.push(`Date:        ${sale.created_at}`);
    lines.push(`Cashier:     ${sale.cashier_name || sale.cashier_email}`);
    lines.push('----------------------------------------');
    sale.items.forEach(it => {
        lines.push(`${it.name} x${it.quantity}`.padEnd(30) + formatPeso(it.line_total));
    });
    lines.push('----------------------------------------');
    lines.push('Subtotal'.padEnd(30) + formatPeso(sale.subtotal));
    if (sale.discount > 0) {
        lines.push((sale.promotion_name ? sale.promotion_name : 'Discount').padEnd(30) + '-' + formatPeso(sale.discount));
    }
    const vat = splitVat(sale.total);
    lines.push('Vatable Sale'.padEnd(30) + formatPeso(vat.net));
    lines.push('VAT (12%)'.padEnd(30) + formatPeso(vat.vat));
    lines.push('TOTAL'.padEnd(30) + formatPeso(sale.total));
    lines.push('Payment (Cash)'.padEnd(30) + formatPeso(sale.amount_received));
    lines.push('Change'.padEnd(30) + formatPeso(sale.change_due));
    lines.push('----------------------------------------');
    lines.push('Thank you for shopping at RAM-YUM!');
    return lines.join('\n');
}

document.getElementById('downloadReceiptBtn').addEventListener('click', () => {
    if (!lastSale) return;
    const blob = new Blob([buildReceiptText(lastSale)], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `receipt-${lastSale.receipt_no}.txt`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
});