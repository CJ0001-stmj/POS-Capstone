// ============ RAM-YUM Customer Shop — cart + checkout ============

function formatPeso(n) {
    const num = Number(n) || 0;
    return '₱' + num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

// cart: Map(productId -> { id, name, price, stock, quantity })
const cart = new Map();

const cartItemsEl = document.getElementById('cartItems');
const cartCountEl = document.getElementById('cartCount');
const cartTotalDisplay = document.getElementById('cartTotalDisplay');
const checkoutBtn = document.getElementById('checkoutBtn');

// Cart is a sticky panel now (not a drawer) — on smaller screens it sits
// below the catalog, so the topbar cart button just scrolls it into view.
document.getElementById('cartToggleBtn').addEventListener('click', () => {
    document.querySelector('.shop-cart')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

document.querySelectorAll('.shop-product-card').forEach((card) => {
    const addBtn = card.querySelector('.add-to-cart-btn');
    addBtn.addEventListener('click', () => {
        const id = card.dataset.id;
        const name = card.dataset.name;
        const price = Number(card.dataset.price);
        const originalPrice = Number(card.dataset.originalPrice);
        const stock = Number(card.dataset.stock);

        const existing = cart.get(id);
        const currentQty = existing ? existing.quantity : 0;
        if (currentQty + 1 > stock) return; // can't exceed what's on the shelf

        cart.set(id, { id, name, price, originalPrice, stock, quantity: currentQty + 1 });
        renderCart();
    });
});

function changeQty(id, delta) {
    const line = cart.get(id);
    if (!line) return;
    const next = line.quantity + delta;
    if (next <= 0) {
        cart.delete(id);
    } else if (next <= line.stock) {
        line.quantity = next;
    }
    renderCart();
}

function renderCart() {
    const lines = Array.from(cart.values());
    const totalQty = lines.reduce((s, l) => s + l.quantity, 0);
    const total = lines.reduce((s, l) => s + l.price * l.quantity, 0);

    cartCountEl.textContent = totalQty;
    cartTotalDisplay.textContent = formatPeso(total);
    checkoutBtn.disabled = lines.length === 0;

    cartItemsEl.innerHTML = lines.length
        ? lines.map((l) => `
            <div class="cart-line" data-id="${l.id}">
                <div style="flex:1;">
                    <div class="cart-line-name">${escapeHtml(l.name)}</div>
                    <div class="cart-line-price">${formatPeso(l.price)} each</div>
                </div>
                <div class="cart-qty-controls">
                    <button type="button" class="qty-minus">−</button>
                    <span>${l.quantity}</span>
                    <button type="button" class="qty-plus">+</button>
                </div>
                <button type="button" class="cart-line-remove"><i class="fa-solid fa-trash"></i></button>
            </div>
        `).join('')
        : '<p class="cart-empty-note">Your cart is empty.</p>';

    cartItemsEl.querySelectorAll('.cart-line').forEach((row) => {
        const id = row.dataset.id;
        row.querySelector('.qty-plus').addEventListener('click', () => changeQty(id, 1));
        row.querySelector('.qty-minus').addEventListener('click', () => changeQty(id, -1));
        row.querySelector('.cart-line-remove').addEventListener('click', () => { cart.delete(id); renderCart(); });
    });
}

// ---------- category tabs + live search (client-side filter) ----------
const categoryTabs = document.getElementById('categoryTabs');
const productSearch = document.getElementById('productSearch');
const productGrid = document.getElementById('productGrid');
const noResultsEl = document.getElementById('noResults');
let activeCategory = 'all';

function applyFilters() {
    const q = productSearch.value.trim().toLowerCase();
    let visibleCount = 0;

    productGrid.querySelectorAll('.shop-product-card').forEach((card) => {
        const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
        const matchesSearch = !q || card.dataset.name.toLowerCase().includes(q);
        const show = matchesCategory && matchesSearch;
        card.classList.toggle('hidden', !show);
        if (show) visibleCount++;
    });

    if (noResultsEl) noResultsEl.style.display = visibleCount === 0 ? 'block' : 'none';
}

if (categoryTabs) {
    categoryTabs.addEventListener('click', (e) => {
        const btn = e.target.closest('.shop-tab');
        if (!btn) return;
        activeCategory = btn.dataset.category;
        categoryTabs.querySelectorAll('.shop-tab').forEach((b) => b.classList.toggle('active', b === btn));
        applyFilters();
    });
}
if (productSearch) {
    productSearch.addEventListener('input', applyFilters);
}

// ---------- checkout modal ----------
const checkoutOverlay = document.getElementById('checkoutOverlay');
const fulfilToggle = document.getElementById('fulfilToggle');
const checkoutSummary = document.getElementById('checkoutSummary');
const checkoutError = document.getElementById('checkoutError');
const customerNameEl = document.getElementById('customerName');
const customerContactEl = document.getElementById('customerContact');
const customerEmailEl = document.getElementById('customerEmail');
const customerNotesEl = document.getElementById('customerNotes');

let fulfilMode = 'order';

// Contact number: digits only, capped at 11 chars (matches the
// maxlength on the input, plus catches paste/IME input that maxlength
// alone can miss).
customerContactEl.addEventListener('input', () => {
    customerContactEl.value = customerContactEl.value.replace(/\D/g, '').slice(0, 11);
});

checkoutBtn.addEventListener('click', () => {
    checkoutError.style.display = 'none';
    renderCheckoutSummary();
    checkoutOverlay.classList.add('show');
});
document.getElementById('checkoutCloseBtn').addEventListener('click', () => {
    checkoutOverlay.classList.remove('show');
});

fulfilToggle.addEventListener('click', (e) => {
    const btn = e.target.closest('.fulfil-btn');
    if (!btn) return;
    fulfilMode = btn.dataset.mode;
    fulfilToggle.querySelectorAll('.fulfil-btn').forEach((b) => b.classList.toggle('active', b === btn));
});

// Prices are VAT-inclusive; the server re-derives price/discount/VAT with
// its own math, so this is just a preview - the confirmed receipt after
// submit is the source of truth.
const VAT_RATE_PREVIEW = 0.12;

function renderCheckoutSummary() {
    const lines = Array.from(cart.values());
    const total = lines.reduce((s, l) => s + l.price * l.quantity, 0);
    const origTotal = lines.reduce((s, l) => s + (l.originalPrice || l.price) * l.quantity, 0);
    const discount = Math.max(0, origTotal - total);
    // Preview only — prices are VAT-inclusive already, so split the total
    // apart to show net sale + VAT. Server re-derives the real numbers
    // (and any promo discount) on submit; this is just so the customer
    // can eyeball the tax before confirming.
    const netAmount = total / (1 + VAT_RATE_PREVIEW);
    const vatAmount = total - netAmount;

    const discountRow = discount > 0
        ? `<div class="r-row"><span>Discount</span><strong>-${formatPeso(discount)}</strong></div>`
        : '';

    checkoutSummary.innerHTML = lines.map((l) => `
        <div class="r-row"><span>${escapeHtml(l.name)} x${l.quantity}</span><strong>${formatPeso(l.price * l.quantity)}</strong></div>
    `).join('')
        + `<div class="r-row"><span>Vatable Sale</span><strong>${formatPeso(netAmount)}</strong></div>`
        + `<div class="r-row"><span>VAT (12%)</span><strong>${formatPeso(vatAmount)}</strong></div>`
        + discountRow
        + `<div class="r-row r-total"><span>Total</span><strong>${formatPeso(total)}</strong></div>`
        + `<p class="vat-inclusive-note">Prices already include 12% VAT. Discounts, if any, are applied at checkout.</p>`;
}

document.getElementById('checkoutSubmitBtn').addEventListener('click', async () => {
    const customerName = customerNameEl.value.trim();
    const customerContact = customerContactEl.value.trim();
    const customerEmail = customerEmailEl.value.trim();
    const notes = customerNotesEl.value.trim();

    if (!customerName) {
        checkoutError.textContent = 'Please enter your name.';
        checkoutError.style.display = 'block';
        return;
    }
    if (!customerContact) {
        checkoutError.textContent = 'A contact number is required.';
        checkoutError.style.display = 'block';
        return;
    }
    if (customerContact.length > 11) {
        checkoutError.textContent = 'Contact number must be at most 11 digits.';
        checkoutError.style.display = 'block';
        return;
    }
    if (!customerEmail) {
        checkoutError.textContent = 'An email address is required — we\'ll send your receipt and order status there.';
        checkoutError.style.display = 'block';
        return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(customerEmail)) {
        checkoutError.textContent = 'Please enter a valid email address.';
        checkoutError.style.display = 'block';
        return;
    }
    checkoutError.style.display = 'none';

    const payload = {
        type: fulfilMode,
        cart: Array.from(cart.values()).map((l) => ({ product_id: Number(l.id), quantity: l.quantity })),
        customer_name: customerName,
        customer_contact: customerContact,
        customer_email: customerEmail,
        notes,
        payment_method: 'cash',
    };

    checkoutOverlay.classList.remove('show');
    document.getElementById('shopLoadingOverlay').classList.add('show');

    try {
        const res = await fetch('customer-order-submit.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        document.getElementById('shopLoadingOverlay').classList.remove('show');

        if (!res.ok || !data.ok) {
            alert(`⚠️ ${data.message || 'Could not submit this. Please try again.'}`);
            checkoutOverlay.classList.add('show');
            return;
        }

        showConfirmation(data);
        cart.clear();
        renderCart();
        customerNameEl.value = '';
        customerContactEl.value = '';
        customerEmailEl.value = '';
        customerNotesEl.value = '';
    } catch (err) {
        document.getElementById('shopLoadingOverlay').classList.remove('show');
        alert("⚠️ Couldn't reach the server. Please try again.");
        checkoutOverlay.classList.add('show');
    }
});

// Holds the data from the most recent successful order/reservation so
// the "Download Receipt" button can build a file from it on demand.
let lastConfirmationData = null;

function showConfirmation(data) {
    lastConfirmationData = data;

    const isReservation = data.type === 'reservation';
    document.getElementById('confirmTitle').textContent = isReservation ? 'Reservation Confirmed!' : 'Order Placed!';
    document.getElementById('confirmRef').textContent = data.reference_no;
    const discountRow = data.discount > 0
        ? `<div class="r-row"><span>Discount${data.promotion_name ? ' (' + escapeHtml(data.promotion_name) + ')' : ''}</span><strong>-${formatPeso(data.discount)}</strong></div>`
        : '';
    document.getElementById('confirmSummary').innerHTML = data.items.map((it) => `
        <div class="r-row"><span>${escapeHtml(it.name)} x${it.quantity}</span><strong>${formatPeso(it.line_total)}</strong></div>
    `).join('')
        + `<div class="r-row"><span>Vatable Sale</span><strong>${formatPeso(data.net_amount)}</strong></div>`
        + `<div class="r-row"><span>VAT (12%)</span><strong>${formatPeso(data.vat_amount)}</strong></div>`
        + discountRow
        + `<div class="r-row r-total"><span>Total</span><strong>${formatPeso(data.total)}</strong></div>`;
    document.getElementById('confirmNote').textContent = isReservation
        ? 'Bring this reference number when you pick up and pay in-store.'
        : 'Head to the counter with this reference number to pay and collect your order.';
    document.getElementById('confirmOverlay').classList.add('show');
}

document.getElementById('confirmDoneBtn').addEventListener('click', () => {
    document.getElementById('confirmOverlay').classList.remove('show');
});

// ---------- downloadable receipt (plain text, no server round-trip) ----------
function buildReceiptText(data) {
    const isReservation = data.type === 'reservation';
    const line = '----------------------------------------';
    const rows = [];
    rows.push('RAM-YUM STORE');
    rows.push(isReservation ? 'RESERVATION RECEIPT' : 'ORDER RECEIPT');
    rows.push(line);
    rows.push(`Reference No: ${data.reference_no}`);
    rows.push(`Customer:     ${data.customer_name}`);
    rows.push(`Date:         ${new Date().toLocaleString('en-PH')}`);
    rows.push(line);
    data.items.forEach((it) => {
        rows.push(`${it.name} x${it.quantity}`.padEnd(28) + formatPeso(it.line_total).padStart(12));
    });
    rows.push(line);
    rows.push('Vatable Sale'.padEnd(28) + formatPeso(data.net_amount).padStart(12));
    rows.push('VAT (12%)'.padEnd(28) + formatPeso(data.vat_amount).padStart(12));
    if (data.discount > 0) {
        const label = 'Discount' + (data.promotion_name ? ` (${data.promotion_name})` : '');
        rows.push(label.padEnd(28) + ('-' + formatPeso(data.discount)).padStart(12));
    }
    rows.push('TOTAL'.padEnd(28) + formatPeso(data.total).padStart(12));
    rows.push(line);
    rows.push(isReservation
        ? 'Bring this reference number when you pick up and pay in-store.'
        : 'Head to the counter with this reference number to pay and collect your order.');
    return rows.join('\n');
}

document.getElementById('confirmDownloadBtn').addEventListener('click', () => {
    if (!lastConfirmationData) return;
    const text = buildReceiptText(lastConfirmationData);
    const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `receipt-${lastConfirmationData.reference_no}.txt`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
});

renderCart();