<?php
/**
 * Public storefront. No login. Customers browse active, in-stock
 * products and either:
 *   - "Order Now"  -> queued in pending_orders, pay/pickup at counter
 *   - "Reserve"     -> queued in reservations, pick up later
 * Both hit customer-order-submit.php, which does the real stock/price
 * work server-side.
 *
 * Promo prices shown here are DISPLAY ONLY - customer-order-submit.php
 * re-derives the real discount server-side under a row lock the same
 * way pos_checkout.php does, so nothing shown on this page is trusted
 * for the actual charge.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/prm/promotion_engine.php';

$db = get_db_connection();

function peso($n): string {
    return '₱' . number_format((float) $n, 2);
}

$search = trim($_GET['q'] ?? '');

$categories = $db->query('SELECT id, name, icon FROM categories ORDER BY sort_order, name')->fetchAll();

$sql = "SELECT id, category_id, name, price, stock_qty FROM products WHERE is_active = 1 AND stock_qty > 0";
$params = [];
if ($search !== '') {
    $sql .= " AND name LIKE :q";
    $params[':q'] = '%' . $search . '%';
}
$sql .= " ORDER BY name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Best display price per product: highest of (its own product promo,
// the storewide promo) - same "best wins" rule pos_checkout.php uses.
$storewidePromo = active_storewide_promotion($db);
$productPromos = all_product_promotions($db);

foreach ($products as &$p) {
    $pct = 0.0;
    $label = null;
    if (isset($productPromos[$p['id']]) && (float) $productPromos[$p['id']]['discount_percent'] > $pct) {
        $pct = (float) $productPromos[$p['id']]['discount_percent'];
        $label = $productPromos[$p['id']]['name'];
    }
    if ($storewidePromo && (float) $storewidePromo['discount_percent'] > $pct) {
        $pct = (float) $storewidePromo['discount_percent'];
        $label = $storewidePromo['name'];
    }
    $p['promo_percent'] = $pct;
    $p['promo_label'] = $label;
    $p['promo_price'] = $pct > 0 ? round((float) $p['price'] * (1 - $pct / 100), 2) : (float) $p['price'];
}
unset($p);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="customer-shop.css">
</head>
<body>

<header class="shop-topbar">
    <div class="shop-brand"><i class="fa-solid fa-bowl-food"></i> RAM-YUM STORE</div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="customer-order-status.php" class="cart-btn"><i class="fa-solid fa-clipboard-list"></i> Track Order</a>
        <button type="button" class="cart-btn" id="cartToggleBtn">
            <i class="fa-solid fa-cart-shopping"></i> Cart <span class="cart-count" id="cartCount">0</span>
        </button>
    </div>
</header>

<main class="shop-content">

    <div class="shop-layout">

        <!-- ============ LEFT: catalog ============ -->
        <section class="shop-catalog">
            <h1 class="shop-title">Welcome🍜</h1>
            <p class="shop-sub">Add items to your cart, then order for today or reserve for later pickup.</p>

            <?php if ($storewidePromo): ?>
            <div class="shop-promo-banner">
                <i class="fa-solid fa-bolt"></i>
                <?= htmlspecialchars($storewidePromo['name']) ?> — <?= rtrim(rtrim(number_format((float) $storewidePromo['discount_percent'], 2), '0'), '.') ?>% off storewide, applied automatically at checkout!
            </div>
            <?php endif; ?>

            <div class="shop-search-row">
                <div class="shop-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="productSearch" placeholder="Search products..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>

            <div class="shop-tabs" id="categoryTabs">
                <button type="button" class="shop-tab active" data-category="all">
                    <i class="fa-solid fa-border-all"></i> All
                </button>
                <?php foreach ($categories as $cat): ?>
                <button type="button" class="shop-tab" data-category="<?= (int) $cat['id'] ?>">
                    <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>"></i> <?= htmlspecialchars($cat['name']) ?>
                </button>
                <?php endforeach; ?>
            </div>

            <div class="shop-product-grid" id="productGrid">
                <?php if (empty($products)): ?>
                    <p class="shop-empty-note">No products match your search.</p>
                <?php else: foreach ($products as $p): ?>
                    <div class="shop-product-card<?= $p['promo_percent'] > 0 ? ' has-promo' : '' ?>" data-id="<?= (int) $p['id'] ?>" data-category="<?= (int) $p['category_id'] ?>"
                         data-name="<?= htmlspecialchars($p['name']) ?>"
                         data-price="<?= (float) $p['promo_price'] ?>" data-original-price="<?= (float) $p['price'] ?>" data-stock="<?= (int) $p['stock_qty'] ?>">
                        <?php if ($p['promo_percent'] > 0): ?>
                            <span class="promo-badge"><i class="fa-solid fa-tag"></i> <?= rtrim(rtrim(number_format($p['promo_percent'], 2), '0'), '.') ?>% OFF</span>
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($p['name']) ?></h3>
                        <div class="product-price-row">
                            <?php if ($p['promo_percent'] > 0): ?>
                                <span class="price-was"><?= peso($p['price']) ?></span>
                                <span class="price-now"><?= peso($p['promo_price']) ?></span>
                            <?php else: ?>
                                <span class="price-now"><?= peso($p['price']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="product-stock"><?= (int) $p['stock_qty'] ?> left in stock</p>
                        <button type="button" class="add-to-cart-btn"><i class="fa-solid fa-plus"></i> Add to Cart</button>
                    </div>
                <?php endforeach; endif; ?>
                <p class="shop-empty-note" id="noResults" style="display:none;">No products match your search.</p>
            </div>
        </section>

        <!-- ============ RIGHT: cart panel ============ -->
        <aside class="shop-cart">
            <div class="cart-panel-head">
                <h3><i class="fa-solid fa-cart-shopping"></i> Your Cart</h3>
            </div>
            <div class="cart-items" id="cartItems">
                <p class="cart-empty-note">Your cart is empty.</p>
            </div>
            <div class="cart-summary">
                <div class="c-row"><span>Total</span><strong id="cartTotalDisplay">₱0.00</strong></div>
            </div>
            <button type="button" class="checkout-btn" id="checkoutBtn" disabled>Checkout</button>
        </aside>

    </div>
</main>

<!-- ============ CHECKOUT MODAL ============ -->
<div class="shop-modal-overlay" id="checkoutOverlay">
    <div class="shop-modal">
        <button type="button" class="shop-modal-close" id="checkoutCloseBtn"><i class="fa-solid fa-xmark"></i></button>
        <h3><i class="fa-solid fa-clipboard-list"></i> Checkout</h3>

        <div class="fulfil-toggle" id="fulfilToggle">
            <button type="button" class="fulfil-btn active" data-mode="order">
                <i class="fa-solid fa-bolt"></i> Order Now<br><small>Pay &amp; pick up today</small>
            </button>
            <button type="button" class="fulfil-btn" data-mode="reservation">
                <i class="fa-solid fa-clock"></i> Reserve<br><small>Set aside for later</small>
            </button>
        </div>

        <label class="shop-field-label">Your name</label>
        <input type="text" id="customerName" class="shop-input" placeholder="Juan Dela Cruz">

        <label class="shop-field-label" id="contactLabel">Contact number</label>
        <input type="text" id="customerContact" class="shop-input" placeholder="09XX XXX XXXX" maxlength="11" inputmode="numeric" pattern="[0-9]*" required>

        <label class="shop-field-label">Email <small>(we'll email your receipt and order status)</small></label>
        <input type="email" id="customerEmail" class="shop-input" placeholder="juan@email.com" required>

        <label class="shop-field-label">Notes (optional)</label>
        <textarea id="customerNotes" class="shop-input" rows="2" placeholder="Any special requests?"></textarea>

        <label class="shop-field-label">Payment method</label>
        <div class="shop-input" style="display:flex; align-items:center; gap:8px; background:#f2ead2;">
            <i class="fa-solid fa-money-bill-wave"></i> Cash only — pay at the counter on pickup
        </div>

        <div class="checkout-summary" id="checkoutSummary"></div>

        <p class="checkout-error" id="checkoutError" style="display:none;"></p>

        <button type="button" class="checkout-submit-btn" id="checkoutSubmitBtn">Submit</button>
    </div>
</div>

<!-- ============ LOADING ============ -->
<div class="shop-modal-overlay" id="shopLoadingOverlay">
    <div class="shop-loading">
        <div class="shop-spinner"></div>
        <p>Submitting...</p>
    </div>
</div>

<!-- ============ CONFIRMATION ============ -->
<div class="shop-modal-overlay" id="confirmOverlay">
    <div class="shop-modal">
        <div class="confirm-check"><i class="fa-solid fa-circle-check"></i></div>
        <h3 id="confirmTitle" style="text-align:center;"></h3>
        <p class="confirm-ref" id="confirmRef"></p>
        <div class="checkout-summary" id="confirmSummary"></div>
        <p class="confirm-note" id="confirmNote"></p>
        <button type="button" class="download-receipt-btn" id="confirmDownloadBtn"><i class="fa-solid fa-download"></i> Download Receipt</button>
        <button type="button" class="checkout-submit-btn" id="confirmDoneBtn">Done</button>
    </div>
</div>

<script src="customer-shop.js"></script>
</body>
</html>