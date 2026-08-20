<?php
session_start();

$current_page = 'cart';
$page_title = "Your Cart | Lechon Delights";
include 'includes/header.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function resolveCartImageSrc($imagePath) {
    $imagePath = trim((string)$imagePath);
    if ($imagePath === '') {
        return 'images/menu/whole-lechon.jpg';
    }

    if (stripos($imagePath, 'http://') === 0 || stripos($imagePath, 'https://') === 0) {
        return $imagePath;
    }

    if (strpos($imagePath, '/') === false) {
        return 'images/menu/' . $imagePath;
    }

    return $imagePath;
}

$cart_items = [];
$subtotal = 0;
$total_quantity = 0;

foreach ($_SESSION['cart'] as $index => $item) {
    $price = (float)($item['price'] ?? 0);
    $quantity = (int)($item['quantity'] ?? 0);
    $item_total = $price * $quantity;

    $subtotal += $item_total;
    $total_quantity += $quantity;

    $cart_items[] = [
        'index' => $index,
        'name' => $item['name'] ?? 'Unknown Item',
        'image' => resolveCartImageSrc($item['image'] ?? ''),
        'price' => $price,
        'quantity' => $quantity,
        'size' => $item['size'] ?? 'Regular',
        'addons' => is_array($item['addons'] ?? null) ? $item['addons'] : [],
        'item_total' => $item_total
    ];
}

$delivery_option = $_SESSION['delivery_option'] ?? 'pickup';
$delivery_location = $_SESSION['delivery_location'] ?? 'metro_manila';
$delivery_fee = 0;

if ($delivery_option === 'delivery' && isset($_SESSION['delivery_fees'][$delivery_location]['fee'])) {
    $delivery_fee = (float)$_SESSION['delivery_fees'][$delivery_location]['fee'];
}

$vat_rate = 0.12;
$vat_amount = round($subtotal * $vat_rate, 2);
$grand_total = $subtotal + $delivery_fee + $vat_amount;
$downpayment = round($grand_total * 0.30, 2);
?>

<section class="cart-page">
    <div class="container">
        <div class="cart-page-header">
            <h1>Your Cart</h1>
            <p>Review your items and order summary before checkout.</p>
        </div>

        <div class="cart-page-layout">
            <div class="cart-items-panel">
                <div class="cart-panel-head">
                    <h2>Cart Items</h2>
                    <button type="button" class="btn-secondary" id="cartPageClearBtn">Clear Cart</button>
                </div>

                <div id="cartPageEmptyState" class="cart-empty-state" <?php echo !empty($cart_items) ? 'style="display:none;"' : ''; ?>>
                    <i class="fas fa-shopping-cart"></i>
                    <p>Your cart is empty.</p>
                    <a href="menu.php" class="btn-primary">Browse Menu</a>
                </div>

                <div id="cartPageItems" class="cart-page-items" <?php echo empty($cart_items) ? 'style="display:none;"' : ''; ?>>
                    <?php foreach ($cart_items as $item): ?>
                    <article class="cart-page-item" data-index="<?php echo (int)$item['index']; ?>">
                        <img class="cart-page-item-image"
                             src="<?php echo htmlspecialchars($item['image']); ?>"
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             onerror="this.onerror=null;this.src='images/menu/whole-lechon.jpg';">
                        <div class="cart-page-item-details">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <?php if (!empty($item['size']) && $item['size'] !== 'Regular'): ?>
                            <p><strong>Size:</strong> <?php echo htmlspecialchars($item['size']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($item['addons'])): ?>
                            <p><strong>Add-ons:</strong> <?php echo htmlspecialchars(implode(', ', $item['addons'])); ?></p>
                            <?php endif; ?>
                            <p><strong>Unit Price:</strong> PHP <?php echo number_format($item['price'], 2); ?></p>
                            <div class="cart-page-qty">
                                <button type="button" class="qty-btn qty-minus" data-action="decrease" data-index="<?php echo (int)$item['index']; ?>">-</button>
                                <span><?php echo (int)$item['quantity']; ?></span>
                                <button type="button" class="qty-btn qty-plus" data-action="increase" data-index="<?php echo (int)$item['index']; ?>">+</button>
                            </div>
                        </div>
                        <div class="cart-page-item-right">
                            <div class="cart-page-item-total">PHP <?php echo number_format($item['item_total'], 2); ?></div>
                            <button type="button" class="remove-btn" data-action="remove" data-index="<?php echo (int)$item['index']; ?>">
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>

            <aside class="cart-summary-panel">
                <h2>Order Summary</h2>
                <div class="summary-row">
                    <span>Items</span>
                    <span id="cartPageItemCount"><?php echo count($cart_items); ?></span>
                </div>
                <div class="summary-row">
                    <span>Total Quantity</span>
                    <span id="cartPageQtyCount"><?php echo (int)$total_quantity; ?></span>
                </div>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span id="cartPageSubtotal">PHP <?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Delivery Fee</span>
                    <span id="cartPageDelivery">PHP <?php echo number_format($delivery_fee, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>VAT (12%)</span>
                    <span id="cartPageVat">PHP <?php echo number_format($vat_amount, 2); ?></span>
                </div>
                <div class="summary-row grand">
                    <span>Grand Total</span>
                    <span id="cartPageGrandTotal">PHP <?php echo number_format($grand_total, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>30% Downpayment</span>
                    <span id="cartPageDownpayment">PHP <?php echo number_format($downpayment, 2); ?></span>
                </div>

                <div class="summary-actions">
                    <a href="menu.php" class="btn-outline">Continue Shopping</a>
                    <a href="checkout.php" class="btn-primary" id="cartPageCheckoutBtn">Proceed to Checkout</a>
                </div>
            </aside>
        </div>
    </div>
</section>

<style>
.cart-page {
    padding: 42px 0 56px;
    background: #f7f5f2;
}

.cart-page-header {
    margin-bottom: 22px;
}

.cart-page-header h1 {
    margin: 0 0 8px;
    color: #2c241f;
}

.cart-page-header p {
    margin: 0;
    color: #6f635b;
}

.cart-page-layout {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(300px, 1fr);
    gap: 20px;
}

.cart-items-panel,
.cart-summary-panel {
    background: #fff;
    border: 1px solid #ece5de;
    border-radius: 14px;
    padding: 18px;
}

.cart-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}

.cart-panel-head h2,
.cart-summary-panel h2 {
    margin: 0;
    font-size: 1.2rem;
    color: #2f2721;
}

.cart-page-items {
    display: grid;
    gap: 12px;
}

.cart-page-item {
    display: grid;
    grid-template-columns: 88px minmax(0, 1fr) auto;
    gap: 12px;
    border: 1px solid #eee8e2;
    border-radius: 12px;
    padding: 12px;
}

.cart-page-item-image {
    width: 88px;
    height: 88px;
    border-radius: 10px;
    object-fit: cover;
    background: #f5f1eb;
}

.cart-page-item-details h3 {
    margin: 0 0 6px;
    font-size: 1rem;
    color: #2f2721;
}

.cart-page-item-details p {
    margin: 0 0 4px;
    color: #6d6058;
    font-size: 0.9rem;
}

.cart-page-qty {
    display: inline-flex;
    align-items: center;
    border: 1px solid #e5ddd4;
    border-radius: 999px;
    overflow: hidden;
    margin-top: 8px;
}

.qty-btn {
    border: none;
    background: #f8f5f0;
    width: 30px;
    height: 30px;
    font-size: 1rem;
    cursor: pointer;
    color: #3f342d;
}

.qty-btn:hover {
    background: #f0eae2;
}

.qty-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
    background: #f6f3ef;
}

.cart-page-qty span {
    min-width: 34px;
    text-align: center;
    font-weight: 600;
    color: #3f342d;
}

.cart-page-item-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: space-between;
    gap: 10px;
}

.cart-page-item-total {
    font-weight: 700;
    color: #8f2f20;
}

.remove-btn {
    border: 1px solid #edd9ce;
    background: #fff7f4;
    color: #8f2f20;
    padding: 7px 10px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.86rem;
}

.remove-btn:hover {
    background: #ffefe9;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 0;
    border-bottom: 1px solid #f1ebe4;
    color: #5e5148;
}

.summary-row.grand {
    font-weight: 700;
    color: #2f2721;
    border-bottom: 1px solid #e6dcd2;
}

.summary-actions {
    display: grid;
    gap: 10px;
    margin-top: 14px;
}

.summary-actions .btn-outline,
.summary-actions .btn-primary {
    text-align: center;
}

.cart-empty-state {
    text-align: center;
    padding: 30px 10px 20px;
    color: #6c6158;
}

.cart-empty-state i {
    font-size: 2rem;
    margin-bottom: 10px;
    color: #c8b6a9;
}

@media (max-width: 992px) {
    .cart-page-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 640px) {
    .cart-page {
        padding: 30px 0 44px;
    }

    .cart-items-panel,
    .cart-summary-panel {
        padding: 14px;
    }

    .cart-page-item {
        grid-template-columns: 70px minmax(0, 1fr);
    }

    .cart-page-item-image {
        width: 70px;
        height: 70px;
    }

    .cart-page-item-right {
        grid-column: 1 / -1;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        margin-top: 4px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cartItemsEl = document.getElementById('cartPageItems');
    const emptyStateEl = document.getElementById('cartPageEmptyState');
    const clearBtn = document.getElementById('cartPageClearBtn');
    const checkoutBtn = document.getElementById('cartPageCheckoutBtn');

    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(ch) { return map[ch]; });
    }

    function formatMoney(value) {
        return `PHP ${Number(value || 0).toFixed(2)}`;
    }

    function resolveImageSrc(imagePath) {
        if (!imagePath) return 'images/menu/whole-lechon.jpg';
        const trimmed = String(imagePath).trim();
        if (!trimmed) return 'images/menu/whole-lechon.jpg';
        if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) return trimmed;
        if (trimmed.includes('/')) return trimmed;
        return `images/menu/${trimmed}`;
    }

    function setSummary(data) {
        const subtotal = Number(data.subtotal || 0);
        const delivery = Number(data.delivery_fee || 0);
        const vat = subtotal * 0.12;
        const grandTotal = subtotal + delivery + vat;
        const downpayment = grandTotal * 0.30;
        const qtyCount = (data.items || []).reduce(function(sum, item) {
            return sum + Number(item.quantity || 0);
        }, 0);

        document.getElementById('cartPageItemCount').textContent = String((data.items || []).length);
        document.getElementById('cartPageQtyCount').textContent = String(qtyCount);
        document.getElementById('cartPageSubtotal').textContent = formatMoney(subtotal);
        document.getElementById('cartPageDelivery').textContent = formatMoney(delivery);
        document.getElementById('cartPageVat').textContent = formatMoney(vat);
        document.getElementById('cartPageGrandTotal').textContent = formatMoney(grandTotal);
        document.getElementById('cartPageDownpayment').textContent = formatMoney(downpayment);

        if (checkoutBtn) {
            checkoutBtn.style.pointerEvents = (data.items || []).length > 0 ? 'auto' : 'none';
            checkoutBtn.style.opacity = (data.items || []).length > 0 ? '1' : '0.6';
        }

        const cartBadge = document.getElementById('cartBadge');
        if (cartBadge) {
            cartBadge.textContent = String(data.cart_count || 0);
        }
    }

    function renderItems(data) {
        const items = data.items || [];
        setSummary(data);

        if (items.length === 0) {
            if (emptyStateEl) emptyStateEl.style.display = 'block';
            if (cartItemsEl) cartItemsEl.style.display = 'none';
            if (cartItemsEl) cartItemsEl.innerHTML = '';
            return;
        }

        if (emptyStateEl) emptyStateEl.style.display = 'none';
        if (cartItemsEl) cartItemsEl.style.display = 'grid';

        const html = items.map(function(item) {
            const addonsLine = item.addons && item.addons.length > 0
                ? `<p><strong>Add-ons:</strong> ${escapeHtml(item.addons.join(', '))}</p>`
                : '';
            const sizeLine = item.size && item.size !== 'Regular'
                ? `<p><strong>Size:</strong> ${escapeHtml(item.size)}</p>`
                : '';
            const availableStock = item.available_stock === null || typeof item.available_stock === 'undefined'
                ? null
                : Number(item.available_stock);
            const canIncrease = availableStock === null ? Number(item.quantity || 0) < 20 : Number(item.quantity || 0) < Math.min(20, availableStock);
            const plusDisabled = canIncrease ? '' : 'disabled';

            return `
                <article class="cart-page-item" data-index="${item.index}">
                    <img class="cart-page-item-image"
                         src="${escapeHtml(resolveImageSrc(item.image))}"
                         alt="${escapeHtml(item.name)}"
                         onerror="this.onerror=null;this.src='images/menu/whole-lechon.jpg';">
                    <div class="cart-page-item-details">
                        <h3>${escapeHtml(item.name)}</h3>
                        ${sizeLine}
                        ${addonsLine}
                        <p><strong>Unit Price:</strong> ${formatMoney(item.price)}</p>
                        <div class="cart-page-qty">
                            <button type="button" class="qty-btn qty-minus" data-action="decrease" data-index="${item.index}">-</button>
                            <span>${Number(item.quantity || 0)}</span>
                            <button type="button" class="qty-btn qty-plus" data-action="increase" data-index="${item.index}" ${plusDisabled}>+</button>
                        </div>
                    </div>
                    <div class="cart-page-item-right">
                        <div class="cart-page-item-total">${formatMoney((Number(item.price || 0) * Number(item.quantity || 0)))}</div>
                        <button type="button" class="remove-btn" data-action="remove" data-index="${item.index}">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>
                </article>
            `;
        }).join('');

        if (cartItemsEl) {
            cartItemsEl.innerHTML = html;
        }
    }

    async function loadCart() {
        try {
            const response = await fetch('get_cart.php');
            const data = await response.json();
            renderItems(data);
        } catch (error) {
            console.error('Error loading cart:', error);
        }
    }

    async function postCartAction(action, index = null) {
        const body = new URLSearchParams({ action: action });
        if (index !== null) {
            body.append('index', String(index));
        }

        const response = await fetch('update_cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        });

        return response.json();
    }

    document.addEventListener('click', async function(e) {
        const actionBtn = e.target.closest('[data-action][data-index]');
        if (actionBtn && actionBtn.closest('.cart-page-item')) {
            const action = actionBtn.getAttribute('data-action');
            const index = actionBtn.getAttribute('data-index');
            try {
                const result = await postCartAction(action, index);
                await loadCart();
                if (result.success) {
                    document.dispatchEvent(new CustomEvent('cartUpdated'));
                } else if (result.message) {
                    alert(result.message);
                }
            } catch (error) {
                console.error('Error updating cart:', error);
            }
        }
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', async function() {
            if (!confirm('Are you sure you want to clear your cart?')) {
                return;
            }
            try {
                const result = await postCartAction('clear');
                await loadCart();
                if (result.success) {
                    document.dispatchEvent(new CustomEvent('cartUpdated'));
                } else if (result.message) {
                    alert(result.message);
                }
            } catch (error) {
                console.error('Error clearing cart:', error);
            }
        });
    }

    loadCart();
});
</script>

<?php include 'includes/footer.php'; ?>
