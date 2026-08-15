<?php
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    header('Location: /index.php');
    exit;
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../shift-guard.php';
require_once __DIR__ . '/../prm/promotion_engine.php';

// Idle session timeout — kill session after 10 min no activity
$SESSION_IDLE_LIMIT = 600; // seconds (10 min)
if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_destroy();
        header('Location: /index.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

// session_start() emits its own Cache-Control header (governed by
// session.cache_limiter in php.ini) which on some hosts defaults to a
// cacheable value. Force it back to no-store so a browser/proxy never
// serves a stale copy of this page — e.g. stock_qty from before a
// restock delivery just bumped it.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$userEmail = $_SESSION['user_email'];
$userRole  = $_SESSION['user_role'] ?? 'cashier';
$db = get_db_connection();

// Pull full_name fresh from the DB (not session) so the user-chip
// picks up name/role edits made via Edit Account without needing to
// log out and back in — session only stores email/role at login time.
$stmt = $db->prepare("SELECT full_name, role FROM users WHERE id = :id");
$stmt->execute([':id' => $_SESSION['user_id']]);
$userRow = $stmt->fetch();
$userFullName = $userRow ? ($userRow['full_name'] ?: null) : null;
if ($userRow) $userRole = $userRow['role'];
$displayName = $userFullName ?: explode('@', $userEmail)[0];
$initials    = strtoupper(substr($displayName, 0, 1));

// Categories
$categories = $db->query('SELECT id, name, icon FROM categories ORDER BY sort_order, name')->fetchAll();

// Active products, grouped by category for the grid + embedded as JSON for the cart/search logic
$products = $db->query(
    'SELECT id, category_id, sku, name, price, stock_qty, low_stock_threshold, expiry_date, is_superseded, image
     FROM products WHERE is_active = 1 ORDER BY name'
)->fetchAll();

// Card falls back to a generic placeholder icon if a product has no
// image set yet (image column NULL/empty).
const POS_FALLBACK_IMAGE = '/pos/product-images/_placeholder.svg';

// Best active clearance promo per product (Near Expiration / Out of Season /
// Slow Selling / Replaced by Newer Model), maintained by the promotion
// engine scan on the Promotions page. Merge it straight onto each product
// row so the grid badge and cart math both read from one place.
$productPromos = all_product_promotions($db);
foreach ($products as &$p) {
    $promo = $productPromos[(int) $p['id']] ?? null;
    $p['promo_id'] = $promo['promotion_id'] ?? null;
    $p['promo_name'] = $promo['name'] ?? null;
    $p['promo_reason'] = $promo['reason'] ?? null;
    $p['promo_reason_label'] = $promo ? (PROMO_ENGINE_LABELS[$promo['reason']] ?? 'Promo') : null;
    $p['promo_discount_percent'] = $promo['discount_percent'] ?? null;

    // Extra one-line detail under the badge - what actually triggered it,
    // not just the generic reason label.
    $p['promo_detail'] = null;

    // Expiry info shown on every card regardless of whether it's already
    // close enough to trigger the Near Expiration promo — cashiers should
    // see a use-by date up front, not just once it's basically urgent.
    $p['expiry_days_left'] = null;
    $p['expiry_label'] = null;
    $p['expiry_class'] = null;
    if (!empty($p['expiry_date'])) {
        $daysLeft = (int) floor((strtotime($p['expiry_date']) - strtotime('today')) / 86400);
        $p['expiry_days_left'] = $daysLeft;
        $p['expiry_label'] = 'Exp. ' . date('M j, Y', strtotime($p['expiry_date']));
        if ($daysLeft <= 0) {
            $p['expiry_class'] = 'expired';
        } elseif ($daysLeft <= 14) {
            $p['expiry_class'] = 'soon';
        } elseif ($daysLeft <= 30) {
            $p['expiry_class'] = 'warn';
        } else {
            $p['expiry_class'] = 'ok';
        }
    }
    if ($promo) {
        switch ($promo['reason']) {
            case 'near_expiration':
                if (!empty($p['expiry_date'])) {
                    $days = (int) floor((strtotime($p['expiry_date']) - strtotime('today')) / 86400);
                    $p['promo_detail'] = 'Expires ' . date('M j, Y', strtotime($p['expiry_date']))
                        . ' (' . ($days <= 0 ? 'today' : "in {$days}d") . ')';
                }
                break;
            case 'slow_selling':
                $p['promo_detail'] = 'No sales in last 30 days';
                break;
            case 'replaced_model':
                $p['promo_detail'] = 'Superseded by newer model';
                break;
        }
    }
}
unset($p);

// Low stock (at or below threshold)
$lowStock = $db->query(
    'SELECT id, name, sku, stock_qty, low_stock_threshold FROM products
     WHERE is_active = 1 AND stock_qty <= low_stock_threshold
     ORDER BY stock_qty ASC LIMIT 8'
)->fetchAll();

// Best sellers — last 30 days by units sold, falling back to all-time if quiet
$bestSellers = $db->query(
    "SELECT p.id, p.name, p.price, p.stock_qty, SUM(si.quantity) AS units_sold
     FROM sale_items si
     JOIN products p ON p.id = si.product_id
     JOIN sales s ON s.id = si.sale_id
     WHERE s.status = 'completed' AND s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
     GROUP BY p.id, p.name, p.price, p.stock_qty
     ORDER BY units_sold DESC
     LIMIT 6"
)->fetchAll();
if (count($bestSellers) === 0) {
    $bestSellers = $db->query(
        "SELECT p.id, p.name, p.price, p.stock_qty, SUM(si.quantity) AS units_sold
         FROM sale_items si
         JOIN products p ON p.id = si.product_id
         JOIN sales s ON s.id = si.sale_id
         WHERE s.status = 'completed'
         GROUP BY p.id, p.name, p.price, p.stock_qty
         ORDER BY units_sold DESC
         LIMIT 6"
    )->fetchAll();
}


// Active storewide promo (if any) - same helper pos_checkout.php uses to
// resolve the real discount, so what the cashier previews in the cart
// matches what actually gets applied at checkout.
$activePromo = active_storewide_promotion($db);

$productsJson = json_encode($products, JSON_NUMERIC_CHECK);
$promoJson = json_encode($activePromo ?: null, JSON_NUMERIC_CHECK);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<link rel="stylesheet" href="/dashboard.css">
<link rel="stylesheet" href="/ai-chatbot.css">
<link rel="stylesheet" href="/pos/pos.css">
<link rel="stylesheet" href="/../idle-timeout.css">
</head>
<body>
<div class="app-shell">

    <?php
    // Cashier gets own nav (sidebar-cashier.php), everyone else gets the
    // shared admin/manager nav. Same DB either way - db.php untouched.
    $__sidebarFile = (($_SESSION['user_role'] ?? '') === 'cashier') ? '/../sidebar-cashier.php' : '../sidebar.php';
    include __DIR__ . '/' . $__sidebarFile;
    ?>

    <div class="main-area">
        <header class="topbar">
            <div style="display:flex; align-items:center; gap:14px;">
                <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <button class="icon-btn sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Collapse sidebar">
                    <i class="fa-solid fa-angles-left"></i>
                </button>
                <div class="topbar-greet">
                    <h1><i class="fa-solid fa-cash-register" style="margin-right:8px;"></i>Point of Sale</h1>
                    <p>Ring up items, review the order, then checkout.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <?php if (($_SESSION['user_role'] ?? '') !== 'cashier') include __DIR__ . '/../notif-bell.php'; ?>
                <div class="user-chip">
                    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                    <div class="who">
                        <strong><?= htmlspecialchars($displayName) ?></strong>
                        <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                    </div>
                    <a href="/../logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
        </header>

        <main class="content pos-content">

            <div class="pos-layout">

                <!-- ============ LEFT: catalog ============ -->
                <section class="pos-catalog">

                    <div class="pos-widgets">
                        <div class="pos-widget">
                            <div class="pos-widget-head">
                                <span><i class="fa-solid fa-triangle-exclamation"></i> Low Stock</span>
                            </div>
                            <div class="pos-widget-body">
                                <?php if (count($lowStock) === 0): ?>
                                    <p class="pos-empty-note">Nothing running low right now.</p>
                                <?php else: foreach ($lowStock as $ls): ?>
                                    <div class="pos-low-row">
                                        <span class="name"><?= htmlspecialchars($ls['name']) ?></span>
                                        <span class="qty <?= $ls['stock_qty'] == 0 ? 'zero' : '' ?>"><?= (int)$ls['stock_qty'] ?> left</span>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>

                        <div class="pos-widget">
                            <div class="pos-widget-head">
                                <span><i class="fa-solid fa-fire"></i> Best Sellers</span>
                            </div>
                            <div class="pos-widget-body">
                                <?php if (count($bestSellers) === 0): ?>
                                    <p class="pos-empty-note">No sales recorded yet.</p>
                                <?php else: foreach ($bestSellers as $bs): ?>
                                    <div class="pos-best-row" data-add-id="<?= (int)$bs['id'] ?>">
                                        <span class="name"><?= htmlspecialchars($bs['name']) ?></span>
                                        <span class="sold"><?= (int)$bs['units_sold'] ?> sold</span>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="pos-search-row">
                        <div class="pos-search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="productSearch" placeholder="Search products or SKU...">
                        </div>
                        <a href="/pos/receipt-history.php" style="text-decoration: none;" class="action-btn" title="Receipt History">
                            <i class="fa-solid fa-clock-rotate-left"></i> 
                            Receipts
                        </a>
                        <button type="button" class="action-btn" id="cashDrawerBtn" title="Cash Drawer">
                            <i class="fa-solid fa-money-bill-wave"></i>
                            <span id="cashDrawerBtnLabel">Cash Drawer</span>
                        </button>
                    </div>

                    <div class="pos-tabs" id="categoryTabs">
                        <button class="pos-tab active" data-category="all">
                            <i class="fa-solid fa-border-all"></i> All
                        </button>
                        <?php foreach ($categories as $cat): ?>
                        <button class="pos-tab" data-category="<?= (int)$cat['id'] ?>">
                            <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>"></i> <?= htmlspecialchars($cat['name']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="pos-product-grid" id="productGrid">
                        <?php foreach ($products as $p): $out = $p['stock_qty'] <= 0; $critical = !$out && $p['stock_qty'] <= 200; $low = !$out && !$critical && $p['stock_qty'] <= $p['low_stock_threshold']; $hasPromo = $p['promo_discount_percent'] !== null; ?>
                        <button type="button" class="pos-product-card <?= $out ? 'out' : ($critical ? 'critical' : '') ?> <?= $hasPromo ? 'has-promo promo-' . htmlspecialchars($p['promo_reason']) : '' ?>"
                                data-id="<?= (int)$p['id'] ?>"
                                data-category="<?= (int)$p['category_id'] ?>"
                                data-name="<?= htmlspecialchars($p['name']) ?>"
                                data-sku="<?= htmlspecialchars($p['sku']) ?>"
                                <?= $out ? 'disabled' : '' ?>>
                            <img class="p-image" src="<?= htmlspecialchars($p['image'] ?: POS_FALLBACK_IMAGE) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= POS_FALLBACK_IMAGE ?>';">
                            <?php if ($hasPromo): ?>
                                <span class="p-promo-badge"><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($p['promo_reason_label']) ?></span>
                                <?php if ($p['promo_detail']): ?>
                                    <span class="p-promo-detail"><?= htmlspecialchars($p['promo_detail']) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <span class="p-name"><?= htmlspecialchars($p['name']) ?></span>
                            <span class="p-sku"><?= htmlspecialchars($p['sku']) ?></span>
                            <?php if ($hasPromo):
                                $discounted = (float)$p['price'] * (1 - (float)$p['promo_discount_percent'] / 100);
                            ?>
                                <span class="p-price">
                                    <span class="p-price-strike">₱<?= number_format((float)$p['price'], 2) ?></span>
                                    ₱<?= number_format($discounted, 2) ?>
                                </span>
                            <?php else: ?>
                                <span class="p-price">₱<?= number_format((float)$p['price'], 2) ?></span>
                            <?php endif; ?>
                            <span class="p-stock <?= $critical ? 'critical' : ($low ? 'low' : '') ?>">
                                <?= $out ? 'Out of stock' : (int)$p['stock_qty'] . ' in stock' ?>
                            </span>
                            <?php if ($p['expiry_label']): ?>
                                <span class="p-expiry p-expiry-<?= $p['expiry_class'] ?>">
                                    <i class="fa-solid fa-hourglass-half"></i> <?= htmlspecialchars($p['expiry_label']) ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <?php endforeach; ?>
                        <p class="pos-empty-note" id="noResults" style="display:none;">No products match your search.</p>
                    </div>
                </section>

                <!-- ============ RIGHT: cart / order summary ============ -->
                <aside class="pos-cart">
                    <div class="pos-cart-head">
                        <h2><i class="fa-solid fa-receipt"></i> Current Order</h2>
                        <button type="button" class="pos-clear-btn" id="clearCartBtn" title="Clear order">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>

                    <?php if ($activePromo): ?>
                    <label class="pos-promo-banner" for="applyPromoToggle">
                        <input type="checkbox" id="applyPromoToggle" checked>
                        <i class="fa-solid fa-tag"></i>
                        <span>Apply <?= htmlspecialchars($activePromo['name']) ?> — <?= rtrim(rtrim(number_format((float)$activePromo['discount_percent'], 2), '0'), '.') ?>% off</span>
                    </label>
                    <?php endif; ?>

                    <div class="pos-cart-items" id="cartItems">
                        <p class="pos-empty-note" id="cartEmptyNote">Tap a product to add it to the order.</p>
                    </div>

                    <div class="pos-cart-summary">
                        <div class="row"><span>Subtotal</span><span id="sumSubtotal">₱0.00</span></div>
                        <div class="row discount" id="sumDiscountRow" style="display:none;">
                            <span id="sumDiscountLabel">Discount</span><span id="sumDiscount">-₱0.00</span>
                        </div>
                        <div class="row total"><span>Total</span><span id="sumTotal">₱0.00</span></div>
                        <div class="row vat-note"><span>incl. 12% VAT</span><span id="sumVat">₱0.00</span></div>

                        <label class="pos-field-label">Payment method</label>
                        <div class="pos-payment-fixed"><i class="fa-solid fa-money-bill-wave"></i> Cash</div>

                        <label class="pos-field-label">Amount received</label>
                        <input type="number" id="amountReceived" class="pos-input" placeholder="0.00" min="0" step="0.01">

                        <div class="row change"><span>Change</span><span id="sumChange">₱0.00</span></div>

                        <button type="button" class="pos-checkout-btn" id="checkoutBtn" disabled>
                            <i class="fa-solid fa-circle-check"></i> Checkout
                        </button>
                    </div>
                </aside>

            </div>

            <button type="button" id="backToTopBtn" class="pos-back-to-top" aria-label="Back to categories">
                <i class="fa-solid fa-arrow-up"></i> Categories
            </button>
        </main>
    </div>
</div>

<!-- ============ CONFIRM MODAL ============ -->
<div class="pos-modal-overlay" id="confirmOverlay">
    <div class="pos-modal">
        <h3><i class="fa-solid fa-clipboard-check"></i> Confirm This Sale</h3>
        <p class="pos-modal-sub">Double-check the order before it's finalized.</p>
        <div class="pos-modal-items" id="confirmItems"></div>
        <div class="pos-modal-totals">
            <div class="row"><span>Subtotal</span><span id="confirmSubtotal">₱0.00</span></div>
            <div class="row discount" id="confirmDiscountRow" style="display:none;">
                <span id="confirmDiscountLabel">Discount</span><span id="confirmDiscount">-₱0.00</span>
            </div>
            <div class="row"><span>Total Due</span><span id="confirmTotal">₱0.00</span></div>
            <div class="row vat-note"><span>incl. 12% VAT</span><span id="confirmVat">₱0.00</span></div>
            <div class="row"><span>Amount Received</span><span id="confirmReceived">₱0.00</span></div>
            <div class="row change"><span>Change</span><span id="confirmChange">₱0.00</span></div>
        </div>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-secondary" id="confirmBack">Go Back &amp; Edit</button>
            <button type="button" class="pos-btn-primary" id="confirmProceed">Confirm &amp; Complete Sale</button>
        </div>
    </div>
</div>

<!-- ============ LOADING OVERLAY ============ -->
<div class="pos-modal-overlay" id="loadingOverlay">
    <div class="pos-loading">
        <div class="pos-spinner"></div>
        <p>Processing transaction &amp; preparing receipt...</p>
    </div>
</div>

<!-- ============ RECEIPT MODAL ============ -->
<div class="pos-modal-overlay pos-receipt-print-target" id="receiptOverlay">
    <div class="pos-modal pos-receipt-modal">
        <div class="pos-receipt-check"><i class="fa-solid fa-circle-check"></i></div>
        <h3 style="text-align:center; justify-content: center; display: flex;">Sale Complete</h3>
        <div class="pos-receipt" id="receiptPaper"></div>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-secondary" id="printReceiptBtn">
                <i class="fa-solid fa-print"></i> Print Receipt
            </button>
            <button type="button" class="pos-btn-primary" id="newSaleBtn">
                <i class="fa-solid fa-plus"></i> New Sale
            </button>
        </div>
        <div class="pos-receipt-followup" id="receiptFollowup" style="display:none;">
            <a href="/pos/receipt-history.php" id="viewReceiptLink" target="_blank" class="table-link"><i class="fa-solid fa-clock-rotate-left"></i> View in Receipt History</a>
            <a href="/pos/stock-monitoring.php" target="_blank" class="table-link"><i class="fa-solid fa-boxes-stacked"></i> View Stock Monitoring</a>
        </div>
    </div>
</div>

<!-- ============ CASH DRAWER: OPEN SHIFT ============ -->
<div class="pos-modal-overlay" id="drawerOpenOverlay">
    <div class="pos-modal">
        <h3><i class="fa-solid fa-cash-register"></i> Start Cash Drawer</h3>
        <p class="pos-modal-sub">Count the cash in your drawer before ringing up any sales, so the system can catch discrepancies at end of shift.</p>
        <label class="pos-field-label">Starting cash</label>
        <input type="number" id="drawerStartingInput" class="pos-input" placeholder="0.00" min="0" step="0.01">
        <p class="void-modal-error" id="drawerOpenError" style="display:none;"></p>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-secondary" id="drawerOpenCancel">Cancel</button>
            <button type="button" class="pos-btn-primary" id="drawerOpenConfirm">Start Shift</button>
        </div>
    </div>
</div>

<!-- ============ CASH DRAWER: CLOSE / COUNT ============ -->
<div class="pos-modal-overlay" id="drawerCloseOverlay">
    <div class="pos-modal">
        <h3><i class="fa-solid fa-calculator"></i> Count &amp; Close Drawer</h3>
        <p class="pos-modal-sub">Count every bill and coin physically in the drawer right now, then enter the total below.</p>
        <label class="pos-field-label">Actual cash counted</label>
        <input type="number" id="drawerActualInput" class="pos-input" placeholder="0.00" min="0" step="0.01">
        <label class="pos-field-label">Note (optional)</label>
        <textarea id="drawerNoteInput" class="pos-input" rows="2" placeholder="e.g. gave wrong change on receipt #1042"></textarea>
        <p class="void-modal-error" id="drawerCloseError" style="display:none;"></p>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-secondary" id="drawerCloseCancel">Cancel</button>
            <button type="button" class="pos-btn-primary" id="drawerCloseConfirm">Close &amp; Reconcile</button>
        </div>
    </div>
</div>

<!-- ============ CASH DRAWER: RESULT ============ -->
<div class="pos-modal-overlay" id="drawerResultOverlay">
    <div class="pos-modal">
        <h3><i class="fa-solid fa-scale-balanced"></i> Drawer Reconciliation</h3>
        <div class="drawer-result-rows" id="drawerResultRows"></div>
        <div class="drawer-discrepancy" id="drawerDiscrepancyBox">
            <span class="drawer-discrepancy-label" id="drawerDiscrepancyLabel">Discrepancy</span>
            <span class="drawer-discrepancy-value" id="drawerDiscrepancyValue">₱0.00</span>
            <span class="drawer-discrepancy-hint" id="drawerDiscrepancyHint"></span>
        </div>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-primary" id="drawerResultClose">Done</button>
        </div>
    </div>
</div>

<script>
window.RAMYUM_PRODUCTS = <?= $productsJson ?: '[]' ?>;
window.RAMYUM_PROMO = <?= $promoJson ?: 'null' ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/onscan.js@1.5.2/onscan.min.js"></script>
<script src="/pos/pos.js"></script>
<div class="pos-print-hide">
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</div>

<script src="/sidebar.js"></script>
<script src="/notif-bell.js"></script>
<script src="/idle-timeout.js"></script>
</body>
</html>