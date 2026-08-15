// ============== BARCODE SCANNER INTEGRATION ==============
onScan.attachTo(document, {
    suffixKeyCodes: [13],     // Enter key ends the scan
    minLength: 3,             // Minimum barcode length
    scanButtonKeyCode: false,
    timeBeforeScan: 80,       // Adjust if scanner is too fast/slow

    onScan: function(barcode, qty) {
        console.log("Scanned:", barcode);
        
        // Find product by SKU or ID (your PRODUCTS array from PHP)
        const product = PRODUCTS.find(p => 
            p.sku === barcode || 
            String(p.id) === barcode
        );

        if (product) {
            addToCart(product.id, 1);
            
            // Optional visual feedback
            showScanToast(product.name);
        } else {
            // Not found - show warning
            showScanToast("Product not found: " + barcode, true);
        }
    },

    onError: function(error) {
        console.warn("Scanner error:", error);
    }
});

// Simple toast notification
function showScanToast(message, isError = false) {
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed; top: 20px; right: 20px; z-index: 9999;
        padding: 12px 20px; border-radius: 8px; font-weight: 700;
        background: ${isError ? '#b3261e' : 'var(--ram-red)'};
        color: white; box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => toast.remove(), 2500);
}


// ============ RAM-YUM POS ============
// Depends on:
//   window.RAMYUM_PRODUCTS  (injected by pos.php - source of truth for price/stock)
//   jsPDF (loaded via CDN in pos.php) for the downloadable receipt

const PRODUCTS = window.RAMYUM_PRODUCTS || [];
const PRODUCTS_BY_ID = new Map(PRODUCTS.map(p => [Number(p.id), p]));
const CHECKOUT_API_URL = 'pos_checkout.php';

// Active storewide promo, e.g. {id, name, discount_percent}. This is only
// a preview for the cashier - pos_checkout.php independently re-resolves
// the live promotion server-side and is the actual source of truth for
// what discount gets applied and recorded on the sale.
const ACTIVE_PROMO = window.RAMYUM_PROMO || null;
const applyPromoToggleEl = document.getElementById('applyPromoToggle');

// cart: Map<productId, {id, name, sku, price, stock_qty, qty}>
const cart = new Map();
let lastReceipt = null;

// Set when the cart was loaded via "Recreate in POS" from Receipt History.
// Non-null means checkout should update that sale in place (status →
// "modified", same receipt_no) instead of ringing up a brand-new one.
let recreateOfSaleId = null;

function promoApplied() {
    // No active promo, or the cashier unchecked the toggle -> no discount.
    return !!ACTIVE_PROMO && (!applyPromoToggleEl || applyPromoToggleEl.checked);
}

function calcDiscount(subtotal) {
    if (!promoApplied() || subtotal <= 0) return 0;
    return Math.round(subtotal * (Number(ACTIVE_PROMO.discount_percent) / 100) * 100) / 100;
}

// Philippine standard VAT (12%), backed OUT of the total since catalog
// prices are VAT-inclusive — this is a cashier-facing preview only.
// pos_checkout.php recomputes it server-side and that's the value that
// actually lands on the sale/receipt.
const VAT_RATE = 0.12;
function calcVat(total) {
    if (total <= 0) return 0;
    return Math.round((total - total / (1 + VAT_RATE)) * 100) / 100;
}

function formatPromoLabel() {
    if (!ACTIVE_PROMO) return 'Discount';
    const pct = Number(ACTIVE_PROMO.discount_percent);
    const pctStr = pct % 1 === 0 ? pct.toFixed(0) : pct.toString();
    return `${ACTIVE_PROMO.name} (-${pctStr}%)`;
}

// ---------- helpers ----------
function formatPeso(n) {
    const num = Number(n) || 0;
    return '₱' + num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function cartSubtotal() {
    let sum = 0;
    for (const line of cart.values()) sum += lineUnitPrice(line) * line.qty;
    return Math.round(sum * 100) / 100;
}

// ---------- product grid: search + category filter ----------
const productGrid = document.getElementById('productGrid');
const productSearch = document.getElementById('productSearch');
const categoryTabs = document.getElementById('categoryTabs');
const noResults = document.getElementById('noResults');
let activeCategory = 'all';

function applyGridFilter() {
    const term = (productSearch.value || '').trim().toLowerCase();
    let visibleCount = 0;

    productGrid.querySelectorAll('.pos-product-card').forEach(card => {
        const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
        const name = (card.dataset.name || '').toLowerCase();
        const sku = (card.dataset.sku || '').toLowerCase();
        const matchesSearch = !term || name.includes(term) || sku.includes(term);
        const show = matchesCategory && matchesSearch;
        card.classList.toggle('hidden', !show);
        if (show) visibleCount++;
    });

    noResults.style.display = visibleCount === 0 ? 'block' : 'none';
}

categoryTabs.addEventListener('click', (e) => {
    const tab = e.target.closest('.pos-tab');
    if (!tab) return;
    categoryTabs.querySelectorAll('.pos-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    activeCategory = tab.dataset.category;
    applyGridFilter();
});

productSearch.addEventListener('input', applyGridFilter);

// ---------- add to cart ----------
function addToCart(id, qtyToAdd = 1) {
    const product = PRODUCTS_BY_ID.get(Number(id));
    if (!product) return;
    if (Number(product.stock_qty) <= 0) return;

    const existing = cart.get(product.id);
    const currentQty = existing ? existing.qty : 0;
    const nextQty = Math.min(currentQty + qtyToAdd, Number(product.stock_qty));

    if (nextQty <= 0) return;

    cart.set(Number(product.id), {
        id: Number(product.id),
        name: product.name,
        sku: product.sku,
        price: Number(product.price),
        stock_qty: Number(product.stock_qty),
        qty: nextQty,
        promo_id: product.promo_id ?? null,
        promo_name: product.promo_name ?? null,
        promo_percent: product.promo_discount_percent !== null && product.promo_discount_percent !== undefined
            ? Number(product.promo_discount_percent) : 0,
    });

    renderCart();
}

// Per-product clearance discount (Near Expiration / Slow Selling / Replaced
// by Newer Model) from the promotion engine — always-on, unlike the
// storewide toggle, since it's tied to the specific item, not the whole sale.
function lineUnitPrice(line) {
    if (!line.promo_percent) return line.price;
    return Math.round(line.price * (1 - line.promo_percent / 100) * 100) / 100;
}

function setLineQty(id, qty) {
    const line = cart.get(Number(id));
    if (!line) return;
    if (qty <= 0) {
        cart.delete(Number(id));
    } else {
        line.qty = Math.min(qty, line.stock_qty);
        cart.set(Number(id), line);
    }
    renderCart();
}

function removeLine(id) {
    cart.delete(Number(id));
    renderCart();
}

// After a sale commits, the server is the source of truth for stock -
// patch it into PRODUCTS_BY_ID and the visible cards so the grid reflects
// reality immediately, without a full page reload.
function reflectStock(productId, stockQty, lowStockThreshold) {
    const product = PRODUCTS_BY_ID.get(Number(productId));
    if (!product) return;

    const remaining = Math.max(0, Number(stockQty));
    product.stock_qty = remaining;
    if (lowStockThreshold !== undefined && lowStockThreshold !== null) {
        product.low_stock_threshold = Number(lowStockThreshold);
    }

    const card = productGrid.querySelector(`.pos-product-card[data-id="${productId}"]`);
    if (!card) return;

    const stockEl = card.querySelector('.p-stock');
    const threshold = Number(product.low_stock_threshold);
    const isOut = remaining <= 0;
    const isCritical = !isOut && remaining <= 200;
    const isLow = !isOut && !isCritical && !Number.isNaN(threshold) && remaining <= threshold;

    card.classList.toggle('out', isOut);
    card.classList.toggle('critical', isCritical);
    card.disabled = isOut;
    if (stockEl) {
        stockEl.textContent = isOut ? 'Out of stock' : `${remaining} in stock`;
        stockEl.classList.toggle('critical', isCritical);
        stockEl.classList.toggle('low', isLow);
    }
}

function applyStockFromReceipt(receipt) {
    for (const item of receipt.items) {
        reflectStock(item.product_id, item.remaining_stock);
    }
}

// ---------- live stock poll ----------
// Picks up restock deliveries (restock-review.php -> restock-actions.php
// bumps products.stock_qty) without the cashier reloading the page.
// Only touches cards whose number actually changed, so an in-progress
// click/scan on the grid is never disrupted mid-poll.
const STOCK_POLL_MS = 8000;
async function pollStockLevels() {
    try {
        const res = await fetch('pos-stock-status.php', { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok) return;

        data.products.forEach((p) => {
            const product = PRODUCTS_BY_ID.get(Number(p.id));
            if (!product) return;
            if (Number(product.stock_qty) === Number(p.stock_qty)
                && Number(product.low_stock_threshold) === Number(p.low_stock_threshold)) {
                return; // unchanged, skip the DOM touch
            }
            reflectStock(p.id, p.stock_qty, p.low_stock_threshold);
        });
    } catch (err) {
        console.error('Stock poll failed:', err);
    }
}
setInterval(pollStockLevels, STOCK_POLL_MS);

// Product grid clicks (event delegation - grid is re-filtered, not rebuilt)
productGrid.addEventListener('click', (e) => {
    const card = e.target.closest('.pos-product-card');
    if (!card || card.disabled) return;
    addToCart(card.dataset.id, 1);
});

// Best-seller widget: click a row to quick-add
document.querySelectorAll('.pos-best-row[data-add-id]').forEach(row => {
    row.addEventListener('click', () => addToCart(row.dataset.addId, 1));
});

// ---------- cart rendering ----------
const cartItemsEl = document.getElementById('cartItems');
const cartEmptyNote = document.getElementById('cartEmptyNote');
const sumSubtotalEl = document.getElementById('sumSubtotal');
const sumDiscountRowEl = document.getElementById('sumDiscountRow');
const sumDiscountLabelEl = document.getElementById('sumDiscountLabel');
const sumDiscountEl = document.getElementById('sumDiscount');
const sumTotalEl = document.getElementById('sumTotal');
const sumVatEl = document.getElementById('sumVat');
const sumChangeEl = document.getElementById('sumChange');
const amountReceivedEl = document.getElementById('amountReceived');
const checkoutBtn = document.getElementById('checkoutBtn');
const clearCartBtn = document.getElementById('clearCartBtn');

// Amount received — cap the whole-number part to 5 digits (max
// ₱99,999.99). type="number" max="" only blocks arrow-key/blur
// validation, not typing, so trim it live on input.
amountReceivedEl?.addEventListener('input', () => {
    const [whole, decimal] = amountReceivedEl.value.split('.');
    if (whole && whole.length > 5) {
        amountReceivedEl.value = whole.slice(0, 5) + (decimal !== undefined ? '.' + decimal : '');
    }
});

function renderCart() {
    cartItemsEl.innerHTML = '';

    if (cart.size === 0) {
        cartEmptyNote.style.display = 'block';
        cartItemsEl.appendChild(cartEmptyNote);
    } else {
        cartEmptyNote.style.display = 'none';
        for (const line of cart.values()) {
            const row = document.createElement('div');
            row.className = 'pos-cart-line';
            row.dataset.id = line.id;
            const unit = lineUnitPrice(line);
            const priceHtml = line.promo_percent
                ? `<span class="p-price-strike">${formatPeso(line.price)}</span>${formatPeso(unit)} each
                   <span class="line-promo-tag"><i class="fa-solid fa-tag"></i> -${line.promo_percent % 1 === 0 ? line.promo_percent.toFixed(0) : line.promo_percent}%</span>`
                : `${formatPeso(unit)} each`;
            row.innerHTML = `
                <div class="line-info">
                    <div class="line-name">${escapeHtml(line.name)}</div>
                    <div class="line-price">${priceHtml}</div>
                </div>
                <div class="pos-qty-stepper">
                    <button type="button" class="qty-minus" aria-label="Decrease quantity">-</button>
                    <span>${line.qty}</span>
                    <button type="button" class="qty-plus" aria-label="Increase quantity">+</button>
                </div>
                <div class="line-total">${formatPeso(unit * line.qty)}</div>
                <button type="button" class="line-remove" aria-label="Remove item"><i class="fa-solid fa-xmark"></i></button>
            `;
            cartItemsEl.appendChild(row);
        }
    }

    const subtotal = cartSubtotal();
    const discount = calcDiscount(subtotal);
    const total = Math.round((subtotal - discount) * 100) / 100;

    sumSubtotalEl.textContent = formatPeso(subtotal);
    if (discount > 0) {
        sumDiscountLabelEl.textContent = formatPromoLabel();
        sumDiscountEl.textContent = '-' + formatPeso(discount);
        sumDiscountRowEl.style.display = 'flex';
    } else {
        sumDiscountRowEl.style.display = 'none';
    }
    sumTotalEl.textContent = formatPeso(total);
    sumVatEl.textContent = formatPeso(calcVat(total));

    syncPaymentAndChange();
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

cartItemsEl.addEventListener('click', (e) => {
    const row = e.target.closest('.pos-cart-line');
    if (!row) return;
    const id = row.dataset.id;
    const line = cart.get(Number(id));
    if (!line) return;

    if (e.target.closest('.qty-plus')) {
        setLineQty(id, line.qty + 1);
    } else if (e.target.closest('.qty-minus')) {
        setLineQty(id, line.qty - 1);
    } else if (e.target.closest('.line-remove')) {
        removeLine(id);
    }
});

clearCartBtn.addEventListener('click', () => {
    if (cart.size === 0) return;
    if (confirm('Clear the current order?')) {
        cart.clear();
        renderCart();
    }
});

if (applyPromoToggleEl) {
    applyPromoToggleEl.addEventListener('change', renderCart);
}

// ---------- payment / change ----------
function currentTotal() {
    const subtotal = cartSubtotal();
    const discount = calcDiscount(subtotal);
    return Math.round((subtotal - discount) * 100) / 100;
}

function syncPaymentAndChange() {
    const total = currentTotal();

    const received = parseFloat(amountReceivedEl.value) || 0;
    const change = Math.max(0, received - total);
    sumChangeEl.textContent = formatPeso(change);

    const hasItems = cart.size > 0;
    const enoughReceived = received >= total && total > 0;
    checkoutBtn.disabled = !(hasItems && enoughReceived);
}

amountReceivedEl.addEventListener('input', syncPaymentAndChange);

// ---------- checkout: confirm modal ----------
const confirmOverlay = document.getElementById('confirmOverlay');
const confirmItems = document.getElementById('confirmItems');
const confirmSubtotal = document.getElementById('confirmSubtotal');
const confirmDiscountRow = document.getElementById('confirmDiscountRow');
const confirmDiscountLabel = document.getElementById('confirmDiscountLabel');
const confirmDiscount = document.getElementById('confirmDiscount');
const confirmTotal = document.getElementById('confirmTotal');
const confirmVat = document.getElementById('confirmVat');
const confirmReceived = document.getElementById('confirmReceived');
const confirmChange = document.getElementById('confirmChange');
const confirmBack = document.getElementById('confirmBack');
const confirmProceed = document.getElementById('confirmProceed');

checkoutBtn.addEventListener('click', () => {
    if (cart.size === 0) return;

    const subtotal = cartSubtotal();
    const discount = calcDiscount(subtotal);
    const total = currentTotal();
    const received = parseFloat(amountReceivedEl.value) || 0;
    const change = Math.max(0, received - total);

    confirmItems.innerHTML = '';
    for (const line of cart.values()) {
        const row = document.createElement('div');
        row.className = 'm-row';
        row.innerHTML = `
            <span class="m-name">${escapeHtml(line.name)}${line.promo_percent ? ` <span class="line-promo-tag"><i class="fa-solid fa-tag"></i> -${line.promo_percent % 1 === 0 ? line.promo_percent.toFixed(0) : line.promo_percent}%</span>` : ''}<span class="m-qty">x${line.qty}</span></span>
            <span class="m-total">${formatPeso(lineUnitPrice(line) * line.qty)}</span>
        `;
        confirmItems.appendChild(row);
    }

    confirmSubtotal.textContent = formatPeso(subtotal);
    if (discount > 0) {
        confirmDiscountLabel.textContent = formatPromoLabel();
        confirmDiscount.textContent = '-' + formatPeso(discount);
        confirmDiscountRow.style.display = 'flex';
    } else {
        confirmDiscountRow.style.display = 'none';
    }
    confirmTotal.textContent = formatPeso(total);
    confirmVat.textContent = formatPeso(calcVat(total));
    confirmReceived.textContent = formatPeso(received);
    confirmChange.textContent = formatPeso(change);

    confirmOverlay.classList.add('show');
});

confirmBack.addEventListener('click', () => confirmOverlay.classList.remove('show'));

// ---------- checkout: submit ----------
const loadingOverlay = document.getElementById('loadingOverlay');
const receiptOverlay = document.getElementById('receiptOverlay');
const receiptPaper = document.getElementById('receiptPaper');

confirmProceed.addEventListener('click', async () => {
    confirmOverlay.classList.remove('show');
    loadingOverlay.classList.add('show');

    const payload = {
        items: Array.from(cart.values()).map(l => ({ product_id: l.id, quantity: l.qty })),
        amount_received: parseFloat(amountReceivedEl.value) || 0,
        payment_method: 'cash',
        apply_promo: promoApplied(),
    };
    if (recreateOfSaleId) {
        payload.recreate_of = recreateOfSaleId;
    }

    try {
        const response = await fetch(CHECKOUT_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await response.json();

        loadingOverlay.classList.remove('show');

        if (!response.ok || !data.ok) {
            alert(`⚠️ ${data.message || 'Checkout failed. Please try again.'}`);
            return;
        }

        lastReceipt = data.sale;
        renderReceipt(lastReceipt);
        receiptOverlay.classList.add('show');
        applyStockFromReceipt(lastReceipt);

        // Point the follow-up links at this specific receipt so the cashier
        // (or a manager) can jump straight to it in the receipts directory,
        // or to the stock board that just got decremented by this sale.
        const viewReceiptLink = document.getElementById('viewReceiptLink');
        const receiptFollowup = document.getElementById('receiptFollowup');
        if (viewReceiptLink && receiptFollowup) {
            viewReceiptLink.href = `receipt-history.php?receipt=${encodeURIComponent(lastReceipt.receipt_no)}`;
            receiptFollowup.style.display = 'flex';
        }

        // Reset the working order now that the sale is committed server-side.
        cart.clear();
        amountReceivedEl.value = '';
        recreateOfSaleId = null;
        renderCart();
    } catch (err) {
        loadingOverlay.classList.remove('show');
        alert("⚠️ Couldn't reach the server. Please try again.");
        console.error('Checkout request failed:', err);
    }
});

function renderReceipt(receipt) {
    const itemsHtml = receipt.items.map(it => `
        <div class="r-line">
            <span>${escapeHtml(it.name)} x${it.quantity}</span>
            <span>${formatPeso(it.line_total)}</span>
        </div>
    `).join('');

    receiptPaper.innerHTML = `
        <div class="r-center r-title">RAM-YUM STORE</div>
        <div class="r-center">Korean &amp; Japanese Store</div>
        <div class="r-center">Brixton Street, Barangay 175, Caloocan, 1421 Metro Manila</div>
        <div class="r-center">TIN: 232-546-236-432</div>
        <div class="r-center">BIR Permit No: FP082024-214502931034</div>
        <hr>
        <div class="r-line"><span>Receipt No.</span><span>${escapeHtml(receipt.receipt_no)}${receipt.status === 'modified' ? ' (Updated)' : ''}</span></div>
        <div class="r-line"><span>Date</span><span>${escapeHtml(receipt.created_at)}</span></div>
        <div class="r-line"><span>Cashier</span><span>${escapeHtml(receipt.cashier_name || receipt.cashier_email)}</span></div>
        <hr>
        ${itemsHtml}
        <hr>
        <div class="r-line"><span>Subtotal</span><span>${formatPeso(receipt.subtotal)}</span></div>
        <div class="r-line"><span>${receipt.promotion_name ? escapeHtml(receipt.promotion_name) : 'Discount'}</span><span>-${formatPeso(receipt.discount)}</span></div>
        <div class="r-line r-total"><span>TOTAL</span><span>${formatPeso(receipt.total)}</span></div>
        <div class="r-line r-item-promo"><span>VATable Sales</span><span>${formatPeso(receipt.vatable_sales)}</span></div>
        <div class="r-line r-item-promo"><span>VAT (12%)</span><span>${formatPeso(receipt.vat_amount)}</span></div>
        <div class="r-line"><span>Payment (${escapeHtml(receipt.payment_method.toUpperCase())})</span><span>${formatPeso(receipt.amount_received)}</span></div>
        <div class="r-line"><span>Change</span><span>${formatPeso(receipt.change_due)}</span></div>
        <hr>
        <div class="r-center">Thank you for shopping with us! 🍜</div>
    `;
}

// ---------- print receipt ----------
document.getElementById('printReceiptBtn').addEventListener('click', () => {
    if (!lastReceipt) return;
    window.print();
});

document.getElementById('newSaleBtn').addEventListener('click', () => {
    receiptOverlay.classList.remove('show');
});

// ---------- consume a cart handed off from Orders & Reservations ----------
(function consumeHandoff() {
    const HANDOFF_KEY = 'ramyum_pos_handoff';
    const raw = sessionStorage.getItem(HANDOFF_KEY);
    if (!raw) return;
    sessionStorage.removeItem(HANDOFF_KEY);
    try {
        const payload = JSON.parse(raw);
        (payload.items || []).forEach(item => {
            const product = PRODUCTS_BY_ID.get(Number(item.product_id));
            if (!product) return;
            const qty = Math.min(Number(item.quantity) || 0, Number(product.stock_qty));
            if (qty <= 0) return;
            cart.set(Number(product.id), {
                id: Number(product.id),
                name: product.name,
                sku: product.sku,
                price: Number(product.price),
                stock_qty: Number(product.stock_qty),
                qty,
            });
        });
        if (applyPromoToggleEl && typeof payload.apply_promo === 'boolean') {
            applyPromoToggleEl.checked = payload.apply_promo;
        }
        if (payload.original_sale_id) {
            recreateOfSaleId = Number(payload.original_sale_id) || null;
        }
        if (cart.size > 0) {
            showScanToast(recreateOfSaleId
                ? 'Receipt loaded — checking out will update the original, not create a new one'
                : 'Order loaded from Orders & Reservations');
        }
    } catch (e) {
        console.warn('Could not load handed-off order:', e);
    }
})();

// ---------- initial paint ----------
renderCart();
// ---------- back-to-categories button ----------
// Tabs scroll out of view once user's deep in product grid — button
// jumps back to top so categories are reachable for filtering again.
(() => {
    const backBtn = document.getElementById('backToTopBtn');
    const tabsEl = document.getElementById('categoryTabs');
    if (!backBtn || !tabsEl) return;

    function toggleBackBtn() {
        const tabsRect = tabsEl.getBoundingClientRect();
        // Tabs no longer visible (scrolled above viewport) → show button
        backBtn.classList.toggle('show', tabsRect.bottom < 0);
    }

    window.addEventListener('scroll', toggleBackBtn, { passive: true });
    toggleBackBtn();

    backBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
})();
// ============ CASH DRAWER RECONCILIATION ============
// Expected Cash = Starting Cash + Cash Sales (this session, completed/
// modified only — voided sales are already excluded since void-sale.php
// flips their status, so refunds/voids fall out on their own).
// Discrepancy   = Actual Cash - Expected Cash
//   negative -> missing cash (shortage / potential loss)
//   positive -> extra cash (overage — still worth flagging)
const DRAWER_API_URL = 'cash-drawer.php';

const drawerBtn          = document.getElementById('cashDrawerBtn');
const drawerBtnLabel     = document.getElementById('cashDrawerBtnLabel');
const drawerOpenOverlay  = document.getElementById('drawerOpenOverlay');
const drawerStartingIn   = document.getElementById('drawerStartingInput');
const drawerOpenError    = document.getElementById('drawerOpenError');
const drawerCloseOverlay = document.getElementById('drawerCloseOverlay');
const drawerActualIn     = document.getElementById('drawerActualInput');
const drawerNoteIn       = document.getElementById('drawerNoteInput');
const drawerCloseError   = document.getElementById('drawerCloseError');
const drawerResultOverlay= document.getElementById('drawerResultOverlay');
const drawerResultRows   = document.getElementById('drawerResultRows');
const drawerDiscBox      = document.getElementById('drawerDiscrepancyBox');
const drawerDiscValue    = document.getElementById('drawerDiscrepancyValue');
const drawerDiscHint     = document.getElementById('drawerDiscrepancyHint');

let drawerIsOpen = false;

function peso2(n) {
    return '₱' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

async function refreshDrawerStatus() {
    if (!drawerBtn) return;
    try {
        const res = await fetch(`${DRAWER_API_URL}?action=status`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        drawerIsOpen = !!(data.ok && data.session);
        drawerBtnLabel.textContent = drawerIsOpen ? 'Close Drawer' : 'Start Drawer';
        drawerBtn.classList.toggle('drawer-open-state', drawerIsOpen);
    } catch (err) {
        console.error('Drawer status check failed:', err);
    }
}

drawerBtn?.addEventListener('click', () => {
    if (drawerIsOpen) {
        drawerActualIn.value = '';
        drawerNoteIn.value = '';
        drawerCloseError.style.display = 'none';
        drawerCloseOverlay.classList.add('show');
    } else {
        drawerStartingIn.value = '';
        drawerOpenError.style.display = 'none';
        drawerOpenOverlay.classList.add('show');
    }
});

document.getElementById('drawerOpenCancel')?.addEventListener('click', () => drawerOpenOverlay.classList.remove('show'));
document.getElementById('drawerCloseCancel')?.addEventListener('click', () => drawerCloseOverlay.classList.remove('show'));
document.getElementById('drawerResultClose')?.addEventListener('click', () => drawerResultOverlay.classList.remove('show'));

document.getElementById('drawerOpenConfirm')?.addEventListener('click', async () => {
    const startingCash = parseFloat(drawerStartingIn.value);
    if (isNaN(startingCash) || startingCash < 0) {
        drawerOpenError.textContent = 'Enter a valid starting cash amount.';
        drawerOpenError.style.display = 'block';
        return;
    }
    try {
        const res = await fetch(DRAWER_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'open', starting_cash: startingCash }),
        });
        const data = await res.json();
        if (!data.ok) {
            drawerOpenError.textContent = data.message || 'Could not start the drawer.';
            drawerOpenError.style.display = 'block';
            return;
        }
        drawerOpenOverlay.classList.remove('show');
        await refreshDrawerStatus();
    } catch (err) {
        drawerOpenError.textContent = 'Network error — please try again.';
        drawerOpenError.style.display = 'block';
    }
});

document.getElementById('drawerCloseConfirm')?.addEventListener('click', async () => {
    const actualCash = parseFloat(drawerActualIn.value);
    if (isNaN(actualCash) || actualCash < 0) {
        drawerCloseError.textContent = 'Enter what you actually counted in the drawer.';
        drawerCloseError.style.display = 'block';
        return;
    }
    try {
        const res = await fetch(DRAWER_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'close', actual_cash: actualCash, note: drawerNoteIn.value.trim() }),
        });
        const data = await res.json();
        if (!data.ok) {
            drawerCloseError.textContent = data.message || 'Could not close the drawer.';
            drawerCloseError.style.display = 'block';
            return;
        }
        drawerCloseOverlay.classList.remove('show');
        showDrawerResult(data.session);
        await refreshDrawerStatus();
    } catch (err) {
        drawerCloseError.textContent = 'Network error — please try again.';
        drawerCloseError.style.display = 'block';
    }
});

function showDrawerResult(s) {
    drawerResultRows.innerHTML = `
        <div class="row"><span>Starting Cash</span><span>${peso2(s.starting_cash)}</span></div>
        <div class="row"><span>+ Cash Sales</span><span>${peso2(s.cash_sales_total)}</span></div>
        <div class="row total"><span>Expected Cash</span><span>${peso2(s.expected_cash)}</span></div>
        <div class="row"><span>Actual Cash Counted</span><span>${peso2(s.actual_cash)}</span></div>
    `;
    const disc = Number(s.discrepancy || 0);
    drawerDiscValue.textContent = (disc > 0 ? '+' : '') + peso2(disc);
    drawerDiscBox.classList.remove('short', 'over', 'balanced');
    if (Math.abs(disc) < 0.01) {
        drawerDiscBox.classList.add('balanced');
        drawerDiscHint.textContent = 'Drawer balanced — no discrepancy.';
    } else if (disc < 0) {
        drawerDiscBox.classList.add('short');
        drawerDiscHint.textContent = 'Missing cash — check for wrong change given, an unrung sale, or an under-counted refund/void.';
    } else {
        drawerDiscBox.classList.add('over');
        drawerDiscHint.textContent = 'Extra cash — check for overcharged customers or a sale rung up twice.';
    }
    drawerResultOverlay.classList.add('show');
}

refreshDrawerStatus();