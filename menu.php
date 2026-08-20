<?php
session_start();
$current_page = 'menu';
$page_title = "Menu & Order | Lechon Delights";
include 'includes/header.php';

$requested_seller_id = isset($_GET['seller_id']) ? (int)$_GET['seller_id'] : 0;
$requested_branch_id = isset($_GET['branch_id']) ? (int)$_GET['branch_id'] : 0;
$storefront_name = '';
$storefront_subtitle = 'Choose from our delicious selection of lechon and Filipino dishes';

// Initialize cart in session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Initialize delivery options
if (!isset($_SESSION['delivery_option'])) {
    $_SESSION['delivery_option'] = 'pickup'; // Default to pickup
}
if (!isset($_SESSION['delivery_location'])) {
    $_SESSION['delivery_location'] = 'metro_manila'; // Default to Metro Manila
}

// Delivery fees based on location
$delivery_fees = [
    'metro_manila' => [
        'name' => 'Metro Manila',
        'fee' => 200,
        'areas' => ['Makati', 'Manila', 'Quezon City', 'Taguig', 'Pasig', 'Mandaluyong', 'San Juan', 'Parañaque', 'Las Piñas', 'Muntinlupa', 'Marikina', 'Caloocan', 'Malabon', 'Navotas', 'Valenzuela', 'Pasay']
    ],
    'luzon' => [
        'name' => 'Luzon Provinces',
        'fee' => 500,
        'areas' => ['Rizal', 'Cavite', 'Laguna', 'Bulacan', 'Pampanga', 'Batangas', 'Cavite City', 'Dasmarinas', 'Bacoor', 'Imus', 'General Trias', 'Tagaytay', 'Santa Rosa', 'Calamba', 'San Pablo', 'Los Baños', 'Malolos', 'Meycauayan', 'San Jose del Monte', 'San Fernando', 'Angeles', 'Mabalacat', 'Lipa', 'Batangas City', 'Tanauan']
    ],
    'visayas_mindanao' => [
        'name' => 'Visayas & Mindanao',
        'fee' => 1000,
        'areas' => ['Cebu', 'Davao', 'Iloilo', 'Bacolod', 'Cagayan de Oro', 'Tacloban', 'Zamboanga', 'General Santos', 'Butuan', 'Iligan']
    ]
];

// Get products from database
require_once 'includes/config.php';

if ($requested_seller_id > 0) {
    $store_stmt = mysqli_prepare($conn, "SELECT COALESCE(NULLIF(TRIM(business_name), ''), full_name) AS store_name FROM users WHERE id = ? LIMIT 1");
    if ($store_stmt) {
        mysqli_stmt_bind_param($store_stmt, "i", $requested_seller_id);
        mysqli_stmt_execute($store_stmt);
        $store_result = mysqli_stmt_get_result($store_stmt);
        $store_row = $store_result ? mysqli_fetch_assoc($store_result) : null;
        $storefront_name = trim((string)($store_row['store_name'] ?? ''));
        if ($store_result) mysqli_free_result($store_result);
        mysqli_stmt_close($store_stmt);
    }

    if ($storefront_name !== '') {
        $storefront_subtitle = 'Order directly from ' . $storefront_name . ' and browse their posted products.';
    }
}

$current_user_address = '';
if (isset($_SESSION['user_id'])) {
    $user_query = "SELECT address FROM users WHERE id = ? LIMIT 1";
    $user_stmt = mysqli_prepare($conn, $user_query);
    if ($user_stmt) {
        mysqli_stmt_bind_param($user_stmt, "i", $_SESSION['user_id']);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        $user_row = mysqli_fetch_assoc($user_result);
        $current_user_address = trim($user_row['address'] ?? '');
        mysqli_stmt_close($user_stmt);
    }
}

// Store locations for pickup (database-driven, with static fallback)
$store_locations = [];
$store_query = "SELECT store_id, store_name, address, city, province, phone, opening_hours, latitude, longitude
                FROM store_locations
                WHERE is_active = 1
                ORDER BY store_name";
$store_result = mysqli_query($conn, $store_query);

if ($store_result && mysqli_num_rows($store_result) > 0) {
    while ($store = mysqli_fetch_assoc($store_result)) {
        $store_locations[] = [
            'id' => (int)$store['store_id'],
            'name' => $store['store_name'],
            'address' => trim($store['address'] . ', ' . $store['city'] . ', ' . $store['province']),
            'city' => $store['city'],
            'province' => $store['province'],
            'phone' => $store['phone'],
            'hours' => $store['opening_hours'],
            'latitude' => is_null($store['latitude']) ? null : (float)$store['latitude'],
            'longitude' => is_null($store['longitude']) ? null : (float)$store['longitude']
        ];
    }
}

if (empty($store_locations)) {
    $store_locations = [
        [
            'id' => 1,
            'name' => 'Main Branch - Makati',
            'address' => '123 Ayala Avenue, Makati City, Metro Manila',
            'city' => 'Makati',
            'province' => 'Metro Manila',
            'phone' => '(02) 1234-5678',
            'hours' => '8:00 AM - 10:00 PM',
            'latitude' => 14.554729,
            'longitude' => 121.024445
        ],
        [
            'id' => 2,
            'name' => 'Quezon City Branch',
            'address' => '456 Tomas Morato Avenue, Quezon City, Metro Manila',
            'city' => 'Quezon City',
            'province' => 'Metro Manila',
            'phone' => '(02) 8765-4321',
            'hours' => '8:00 AM - 10:00 PM',
            'latitude' => 14.632916,
            'longitude' => 121.033203
        ],
        [
            'id' => 3,
            'name' => 'Alabang Branch',
            'address' => '789 Commerce Avenue, Muntinlupa, Metro Manila',
            'city' => 'Muntinlupa',
            'province' => 'Metro Manila',
            'phone' => '(02) 3456-7890',
            'hours' => '8:00 AM - 10:00 PM',
            'latitude' => 14.425533,
            'longitude' => 121.039489
        ],
        [
            'id' => 4,
            'name' => 'Antipolo Branch',
            'address' => '101 Sumulong Highway, Antipolo, Rizal',
            'city' => 'Antipolo',
            'province' => 'Rizal',
            'phone' => '(02) 9876-5432',
            'hours' => '8:00 AM - 9:00 PM',
            'latitude' => 14.589768,
            'longitude' => 121.173599
        ]
    ];
}

$default_pickup_location = (int)($_SESSION['pickup_location'] ?? ($store_locations[0]['id'] ?? 1));
if ($requested_branch_id > 0) {
    foreach ($store_locations as $branch_option) {
        if ((int)$branch_option['id'] === $requested_branch_id) {
            $default_pickup_location = $requested_branch_id;
            $_SESSION['pickup_location'] = $requested_branch_id;
            break;
        }
    }
}

// Compute total sold per product for best/top-seller filtering
$total_sold_map = [];
$sales_query = "SELECT
                    p.id,
                    COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.quantity ELSE 0 END), 0) AS total_sold
                FROM products p
                LEFT JOIN order_items oi
                    ON (oi.product_id = p.product_id OR oi.product_id = CAST(p.id AS CHAR))
                LEFT JOIN orders o
                    ON oi.order_id = o.id
                    AND o.is_archived = 0
                    AND o.status <> 'cancelled'
                WHERE p.is_archived = 0
                GROUP BY p.id";
$sales_result = mysqli_query($conn, $sales_query);
if ($sales_result) {
    while ($sales_row = mysqli_fetch_assoc($sales_result)) {
        $total_sold_map[(int)$sales_row['id']] = (int)$sales_row['total_sold'];
    }
}
$query = "SELECT p.*, COALESCE(i.current_stock, p.stock) as stock 
          FROM products p 
          LEFT JOIN inventory i ON p.id = i.product_id AND i.inventory_date = CURDATE() AND i.is_archived = 0
          WHERE p.is_archived = 0 AND p.is_active = 1";
if ($requested_seller_id > 0) {
    $query .= " AND p.seller_id = " . (int)$requested_seller_id;
}
$query .= " ORDER BY p.category, p.name";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Database query failed: " . mysqli_error($conn));
}

$menu_categories = [];
$product_details = [];

// Check if we got any products
if (mysqli_num_rows($result) > 0) {
    while ($product = mysqli_fetch_assoc($result)) {
        $category = $product['category'];
        if (!isset($menu_categories[$category])) {
            $menu_categories[$category] = [];
        }
        
        // Parse product details
        $sizes = ['Regular']; // Always include Regular size
        $addons = [];
        $weights = [];
        $good_for = [];
        $size_prices = [];
        
        // Set default Regular size values
        $weights['Regular'] = $product['weight_info'] ?? '';
        $good_for['Regular'] = $product['pax_info'] ?? '';
        $size_prices['Regular'] = $product['price'];
        
        // Parse sizes if they exist
        if ($product['sizes']) {
            $sizes_data = json_decode($product['sizes'], true);
            if ($sizes_data && is_array($sizes_data)) {
                foreach ($sizes_data as $size) {
                    if (isset($size['name'])) {
                        $size_name = $size['name'];
                        if (!in_array($size_name, $sizes)) {
                            $sizes[] = $size_name;
                        }
                        $weights[$size_name] = $size['weight'] ?? $product['weight_info'] ?? '';
                        $good_for[$size_name] = $size['good_for'] ?? $product['pax_info'] ?? '';
                        $size_prices[$size_name] = $size['price'] ?? $product['price'];
                    }
                }
            }
        }
        
        // Parse addons if they exist
        if ($product['addons']) {
            $addons_data = json_decode($product['addons'], true);
            if ($addons_data && is_array($addons_data)) {
                $addons = $addons_data;
            }
        }
        
        $product_info = [
            'id' => $product['id'], // Numeric ID
            'product_id' => $product['product_id'], // String product_id like 'wl-001'
            'name' => $product['name'],
            'description' => $product['description'],
            'base_price' => $product['price'],
            'image' => $product['image'],
            'sizes' => $sizes,
            'weights' => $weights,
            'good_for' => $good_for,
            'size_prices' => $size_prices,
            'addons' => $addons,
            'category' => $category,
            'general_weight' => $product['weight_info'],
            'general_pax' => $product['pax_info'],
            'stock' => $product['stock'] ?? 0,
            'avg_rating' => $product['avg_rating'] ?? 0,
            'review_count' => $product['review_count'] ?? 0,
            'total_sold' => $total_sold_map[(int)$product['id']] ?? 0
        ];
        
        $menu_categories[$category][] = $product_info;
        $product_details[$product['id']] = $product_info;
    }
} else {
    error_log("No products found in database");
}

mysqli_close($conn);

// Store product details in session for cart
$_SESSION['product_details'] = $product_details;
$_SESSION['delivery_fees'] = $delivery_fees;
$_SESSION['store_locations'] = $store_locations;

$store_display_name = $storefront_name !== '' ? $storefront_name : 'Lechon Delights';
$store_display_subtitle = $storefront_subtitle;
$selected_pickup_branch = null;
foreach ($store_locations as $branch_option) {
    if ((int)($branch_option['id'] ?? 0) === (int)$default_pickup_location) {
        $selected_pickup_branch = $branch_option;
        break;
    }
}

$breadcrumb_location = 'Marketplace';
if ($selected_pickup_branch) {
    $city = trim((string)($selected_pickup_branch['city'] ?? ''));
    $province = trim((string)($selected_pickup_branch['province'] ?? ''));
    $breadcrumb_location = trim($city . ($province !== '' ? ', ' . $province : ''));
    if ($breadcrumb_location === '') $breadcrumb_location = 'Marketplace';
}

$category_keys = array_values(array_filter(array_keys($menu_categories), static function ($category) {
    return trim((string)$category) !== '';
}));
$store_category_line = !empty($category_keys) ? implode(' • ', array_slice($category_keys, 0, 2)) : 'Lechon • Filipino';

$store_item_count = count($product_details);
$store_min_price = null;
$store_rating_weighted = 0.0;
$store_review_total = 0;
$store_logo_image = '';

foreach ($product_details as $product_info) {
    if (isset($product_info['size_prices']) && is_array($product_info['size_prices']) && !empty($product_info['size_prices'])) {
        $product_min = min(array_map('floatval', $product_info['size_prices']));
        $store_min_price = $store_min_price === null ? $product_min : min($store_min_price, $product_min);
    }

    $item_reviews = (int)($product_info['review_count'] ?? 0);
    $item_rating = (float)($product_info['avg_rating'] ?? 0);
    if ($item_reviews > 0 && $item_rating > 0) {
        $store_rating_weighted += ($item_rating * $item_reviews);
        $store_review_total += $item_reviews;
    }

    if ($store_logo_image === '') {
        $image_path = trim((string)($product_info['image'] ?? ''));
        if ($image_path !== '') {
            if (stripos($image_path, 'http://') === 0 || stripos($image_path, 'https://') === 0) {
                $store_logo_image = $image_path;
            } elseif (strpos($image_path, '/') === false) {
                $store_logo_image = 'images/menu/' . $image_path;
            } else {
                $store_logo_image = $image_path;
            }
        }
    }
}

$store_rating_value = $store_review_total > 0 ? ($store_rating_weighted / $store_review_total) : 0;
$store_rating_label = $store_review_total > 0 ? number_format($store_rating_value, 1) . '/5 (' . number_format($store_review_total) . ')' : 'No ratings yet';
$store_price_label = $store_min_price !== null ? 'Starts at ₱' . number_format($store_min_price, 2) : 'No active menu yet';

$store_initials_parts = preg_split('/\s+/', trim($store_display_name));
$store_initials = '';
if (is_array($store_initials_parts)) {
    foreach ($store_initials_parts as $part) {
        if ($part === '') continue;
        $store_initials .= strtoupper(substr($part, 0, 1));
        if (strlen($store_initials) >= 2) break;
    }
}
if ($store_initials === '') $store_initials = 'LD';
?>

<!-- Product Preview Modal -->
<div class="product-preview-modal" id="productPreviewModal">
    <div class="preview-modal-content">
        <button class="preview-close" id="previewClose">&times;</button>
        <div class="preview-body">
            <div class="preview-image">
                <img id="previewProductImage" src="" alt="">
            </div>
            <div class="preview-details">
                <h3 id="previewProductName"></h3>
                <p class="preview-description" id="previewDescription"></p>
                
                <div class="preview-price-section">
                    <h4>Price: <span id="previewPrice" class="price-amount">₱0.00</span></h4>
                    <div class="size-weight-info" id="sizeWeightInfo"></div>
                </div>
                
                <div class="preview-options">
                    <div class="size-selection">
                        <label>Select Size:</label>
                        <div class="size-buttons" id="previewSizeButtons"></div>
                    </div>
                    
                    <div class="addons-selection" id="previewAddonsSection">
                        <label>Add-ons (Optional):</label>
                        <div class="addons-list" id="previewAddonsList"></div>
                    </div>
                    
                    <div class="quantity-selection">
                        <label>Quantity:</label>
                        <div class="quantity-control">
                            <button type="button" class="qty-minus">-</button>
                            <input type="number" class="qty-input" value="1" min="1" max="20">
                            <button type="button" class="qty-plus">+</button>
                        </div>
                    </div>
                </div>
                
                <div class="order-summary" id="previewOrderSummary">
                    <h4>Order Summary</h4>
                    <div class="summary-details">
                        <p>Product: <span id="summaryProduct"></span></p>
                        <p>Size: <span id="summarySize">Regular</span></p>
                        <p>Add-ons: <span id="summaryAddons">None</span></p>
                        <p>Quantity: <span id="summaryQuantity">1</span></p>
                        <p>Unit Price: <span id="summaryUnitPrice">₱0.00</span></p>
                        <p class="summary-total">Item Total: <span id="summaryTotal">₱0.00</span></p>
                    </div>
                </div>
                
                <button class="btn-primary add-to-cart-confirm" id="addToCartConfirm">
                    <i class="fas fa-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
    <div class="preview-overlay" id="previewOverlay"></div>
</div>

<section class="page-header storefront-header">
    <div class="container">
        <nav class="store-breadcrumb" aria-label="Breadcrumb">
            <a href="locations.php"><?php echo htmlspecialchars($breadcrumb_location); ?></a>
            <span class="breadcrumb-sep">&rsaquo;</span>
            <a href="index.php#marketplaceStores">Store list</a>
            <span class="breadcrumb-sep">&rsaquo;</span>
            <span class="is-current"><?php echo htmlspecialchars($store_display_name); ?></span>
        </nav>
        <div class="storefront-overview">
            <div class="store-logo-tile">
                <?php if ($store_logo_image !== ''): ?>
                    <img src="<?php echo htmlspecialchars($store_logo_image); ?>" alt="<?php echo htmlspecialchars($store_display_name); ?>" loading="lazy" onerror="this.style.display='none';">
                <?php endif; ?>
                <span class="store-logo-initials"><?php echo htmlspecialchars($store_initials); ?></span>
            </div>
            <div class="storefront-copy">
                <p class="storefront-categories"><?php echo htmlspecialchars($store_category_line); ?></p>
                <h1><?php echo htmlspecialchars($store_display_name); ?></h1>
                <p class="storefront-subtitle"><?php echo htmlspecialchars($store_display_subtitle); ?></p>
                <div class="storefront-meta-row">
                    <span><i class="fas fa-motorcycle"></i> Delivery and pickup available</span>
                    <span><i class="fas fa-receipt"></i> <?php echo htmlspecialchars($store_price_label); ?></span>
                    <span><i class="fas fa-utensils"></i> <?php echo number_format($store_item_count); ?> items</span>
                </div>
                <div class="storefront-meta-row storefront-meta-row-secondary">
                    <a href="#menu"><i class="fas fa-star"></i> <?php echo htmlspecialchars($store_rating_label); ?></a>
                    <a href="#menu"><i class="far fa-comment-dots"></i> See menu</a>
                    <a href="locations.php"><i class="fas fa-circle-info"></i> More info</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Menu Section -->
<section class="menu-section" id="menu">
    <div class="container">
        <!-- Category Navigation -->
        <div class="category-nav">
            <div class="category-list">
                <?php foreach (array_keys($menu_categories) as $category): ?>
                <a href="#<?php echo strtolower(str_replace(' ', '-', $category)); ?>" class="category-link">
                    <?php echo $category; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="menu-filter-bar">
            <label class="menu-search-field" for="menuSearchInput">
                <i class="fas fa-magnifying-glass"></i>
                <input type="search" id="menuSearchInput" placeholder="Search dishes, categories, or keywords">
            </label>
            <label for="menuSortFilter">Filter Menu:</label>
            <select id="menuSortFilter">
                <option value="default" selected>Default</option>
                <option value="lowest_price">Lowest Price</option>
                <option value="highest_price">Highest Price</option>
                <option value="best_top_seller">Best / Top Seller</option>
                <option value="near_me">Near Me (Pickup Store)</option>
            </select>
        </div>

        <?php if (empty($menu_categories)): ?>
        <div class="menu-filter-bar" style="margin-top:16px;">
            <label>Storefront update:</label>
            <span style="color:#6b7280;font-weight:600;">This store has no active posted products yet.</span>
            <a href="index.php#marketplaceStores" class="btn-primary" style="margin-left:auto;">Back to Stores</a>
        </div>
        <?php endif; ?>

        <!-- Menu Items by Category -->
        <?php foreach ($menu_categories as $category => $items): ?>
        <div class="menu-category" id="<?php echo strtolower(str_replace(' ', '-', $category)); ?>">
            <h2 class="category-title"><?php echo $category; ?></h2>
            <div class="menu-items-grid">
                <?php foreach ($items as $item): ?>
                 <div class="menu-item <?php if ($item['stock'] <= 0) echo 'item-unavailable'; ?>"
                     data-product-id="<?php echo $item['id']; ?>"
                     data-min-price="<?php echo htmlspecialchars((string)min($item['size_prices'])); ?>"
                     data-search="<?php echo htmlspecialchars(strtolower(trim($item['name'] . ' ' . $item['category'] . ' ' . strip_tags($item['description'])))); ?>"
                     data-total-sold="<?php echo (int)$item['total_sold']; ?>">
<?php
    $imagePath = $item['image'] ?? '';
    $placeholderText = urlencode($item['name']);
    if (empty($imagePath)) {
        $imageSrc = 'https://via.placeholder.com/400x300?text=' . $placeholderText;
    } elseif (stripos($imagePath, 'http://') === 0 || stripos($imagePath, 'https://') === 0) {
        $imageSrc = $imagePath;
    } elseif (strpos($imagePath, '/') === false) {
        $imageSrc = 'images/menu/' . $imagePath;
    } else {
        $imageSrc = $imagePath;
    }
?>
                    <?php if ($item['stock'] <= 0): ?>
                        <div class="item-sold-out-overlay">
                            <span>Sold Out</span>
                        </div>
                    <?php endif; ?>
                    <div class="item-image">
                        <img src="<?php echo htmlspecialchars($imageSrc); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" 
                             onerror="this.src='https://via.placeholder.com/400x300?text=<?php echo $placeholderText; ?>'">
                        <span class="item-price-tag">From ₱<?php echo number_format(min($item['size_prices']), 2); ?></span>
                        <?php if (($item['total_sold'] ?? 0) > 0): ?>
                        <span class="top-seller-badge">Top Seller</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="item-content">
                        <h3><?php echo $item['name']; ?></h3>
                        <div class="item-rating">
                            <?php
                            $rating = floatval($item['avg_rating']);
                            $review_count = intval($item['review_count']);
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $rating) {
                                    echo '<i class="fas fa-star"></i>'; // Full star
                                } elseif ($i - 0.5 <= $rating) {
                                    echo '<i class="fas fa-star-half-alt"></i>'; // Half star
                                } else {
                                    echo '<i class="far fa-star"></i>'; // Empty star
                                }
                            }
                            ?>
                            <span class="review-count">(<?php echo $review_count; ?>)</span>
                        </div>
                        <p class="item-description"><?php echo $item['description']; ?></p>
                        
                        <!-- Display weight and pax information -->
                        <?php if (!empty($item['general_weight']) || !empty($item['general_pax'])): ?>
                        <div class="item-specs">
                            <?php if (!empty($item['general_weight'])): ?>
                            <div class="spec">
                                <i class="fas fa-weight"></i>
                                <span><?php echo $item['general_weight']; ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($item['general_pax'])): ?>
                            <div class="spec">
                                <i class="fas fa-users"></i>
                                <span><?php echo $item['general_pax']; ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($item['sizes']) && count($item['sizes']) > 1): ?>
                        <div class="size-options">
                            <label>Available Sizes:</label>
                            <div class="size-buttons">
                                <?php foreach ($item['sizes'] as $size): ?>
                                <button type="button" class="size-btn" data-size="<?php echo htmlspecialchars($size); ?>">
                                    <?php echo $size; ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($item['addons'])): ?>
                        <div class="addon-options">
                            <label>Available Add-ons:</label>
                            <?php foreach ($item['addons'] as $addon): ?>
                            <div class="addon-item">
                                <i class="fas fa-plus-circle"></i>
                                <span><?php echo $addon; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="item-actions">
                            <!-- In the menu items loop, update the view-details-btn: -->
                            <button type="button" class="btn-primary view-details-btn"
                                    data-id="<?php echo $item['id']; ?>"
                                    data-product-id="<?php echo $item['product_id']; ?>"
                                    data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                    data-description="<?php echo htmlspecialchars($item['description']); ?>"
                                    data-image="<?php echo htmlspecialchars($imageSrc); ?>"
                                    data-sizes='<?php echo json_encode($item['sizes']); ?>'
                                    data-weights='<?php echo json_encode($item['weights']); ?>'
                                    data-good-for='<?php echo json_encode($item['good_for']); ?>'
                                    data-size-prices='<?php echo json_encode($item['size_prices']); ?>'
                                    data-addons='<?php echo json_encode($item['addons']); ?>'
                                    data-avg-rating='<?php echo $item['avg_rating']; ?>'
                                    data-stock="<?php echo $item['stock']; ?>"
                                    <?php if ($item['stock'] <= 0) echo 'disabled'; ?>>
                                <i class="fas fa-<?php echo ($item['stock'] <= 0) ? 'ban' : 'eye'; ?>"></i> 
                                <?php echo ($item['stock'] <= 0) ? 'Sold Out' : 'View Details'; ?>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Cart Sidebar -->
<div class="cart-overlay" id="cartOverlay"></div>
<div class="cart-sidebar" id="cartSidebar">
    <div class="cart-header">
        <h3><i class="fas fa-shopping-cart"></i> Your Cart</h3>
        <button class="cart-close" id="cartClose">&times;</button>
    </div>
    
    <div class="cart-body" id="cartBody">
        <div class="cart-empty" id="cartEmpty">
            <i class="fas fa-shopping-cart"></i>
            <p>Your cart is empty</p>
            <a href="#menu" class="btn-primary">Browse Menu</a>
        </div>
        
        <div class="cart-items" id="cartItems" style="display: none;">
            <!-- Cart items will be dynamically added here -->
        </div>
    </div>
    
    <div class="cart-footer" id="cartFooter" style="display: none;">
        <div class="cart-summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span id="cartSubtotal">₱0.00</span>
            </div>
            <div class="summary-row total">
                <span>Total:</span>
                <span id="cartTotal">₱0.00</span>
            </div>
        </div>
        
        <div class="cart-actions">
            <button class="btn-secondary" id="clearCart">Clear Cart</button>
            <button class="btn-primary" id="checkoutBtn" <?php echo empty($_SESSION['cart']) ? 'disabled' : ''; ?>>
                Proceed to Checkout
            </button>
        </div>
    </div>
</div>

<!-- Cart Toggle Button -->
<button class="cart-toggle-btn" id="menuCartToggle" title="View Cart" data-tooltip="View Cart">
    <i class="fas fa-shopping-cart"></i>
    <span class="cart-count-badge" id="cartCount"><?php echo count($_SESSION['cart']); ?></span>
</button>

<!-- Add SweetAlert2 Library -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Product Preview Modal
    const productPreviewModal = document.getElementById('productPreviewModal');
    const previewOverlay = document.getElementById('previewOverlay');
    const previewClose = document.getElementById('previewClose');
    const addToCartConfirm = document.getElementById('addToCartConfirm');
    
    const menuSortFilter = document.getElementById('menuSortFilter');
    const menuSearchInput = document.getElementById('menuSearchInput');
    const useNearMeStoreBtn = document.getElementById('useNearMeStore');
    const nearMeStatus = document.getElementById('nearMeStatus');
    const currentUserAddress = <?php echo json_encode($current_user_address); ?>;
    const storeLocations = <?php echo json_encode($store_locations); ?>;
    let menuSearchQuery = '';
    
    // Current product being viewed
    let currentProduct = null;

    // Preserve default order for reset behavior
    document.querySelectorAll('.menu-items-grid').forEach((grid) => {
        Array.from(grid.querySelectorAll('.menu-item')).forEach((item, index) => {
            item.dataset.defaultIndex = index;
        });
    });

    function toRadians(value) {
        return value * (Math.PI / 180);
    }

    function calculateDistanceKm(lat1, lon1, lat2, lon2) {
        const earthRadiusKm = 6371;
        const dLat = toRadians(lat2 - lat1);
        const dLon = toRadians(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return earthRadiusKm * c;
    }

    function setNearMeStatus(message, isError = false) {
        if (!nearMeStatus) return;
        nearMeStatus.textContent = message;
        nearMeStatus.classList.toggle('error', isError);
    }

    function normalizeMenuSearch(value) {
        return (value || '').toString().toLowerCase().trim().replace(/\s+/g, ' ');
    }

    function selectStoreById(storeId) {
        const radio = document.querySelector(`input[name="pickup_location"][value="${storeId}"]`);
        if (radio) {
            radio.checked = true;
            return true;
        }
        return false;
    }

    function findNearestStoreFromCoordinates(lat, lng) {
        let nearestStore = null;
        let nearestDistance = Number.POSITIVE_INFINITY;

        storeLocations.forEach((store) => {
            if (store.latitude === null || store.longitude === null || typeof store.latitude === 'undefined' || typeof store.longitude === 'undefined') {
                return;
            }

            const distance = calculateDistanceKm(lat, lng, parseFloat(store.latitude), parseFloat(store.longitude));
            if (distance < nearestDistance) {
                nearestDistance = distance;
                nearestStore = store;
            }
        });

        return { nearestStore, nearestDistance };
    }

    function inferNearestStoreFromAddress(addressText) {
        if (!addressText) return null;

        const normalized = addressText.toLowerCase();
        const matchedStore = storeLocations.find((store) => {
            const city = (store.city || '').toLowerCase();
            const province = (store.province || '').toLowerCase();
            return (city && normalized.includes(city)) || (province && normalized.includes(province));
        });

        return matchedStore || null;
    }

    function getBrowserPosition() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Geolocation not supported'));
                return;
            }

            navigator.geolocation.getCurrentPosition(resolve, reject, {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 300000
            });
        });
    }

    async function applyNearMeStoreSelection() {
        setNearMeStatus('Finding nearest store...');

        try {
            const position = await getBrowserPosition();
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            const { nearestStore, nearestDistance } = findNearestStoreFromCoordinates(lat, lng);

            if (nearestStore && selectStoreById(nearestStore.id)) {
                setNearMeStatus(`Nearest branch selected: ${nearestStore.name} (${nearestDistance.toFixed(1)} km)`);
                return true;
            }
        } catch (err) {
            const fallbackStore = inferNearestStoreFromAddress(currentUserAddress);
            if (fallbackStore && selectStoreById(fallbackStore.id)) {
                setNearMeStatus(`Using your saved address, nearest branch selected: ${fallbackStore.name}`);
                return true;
            }
        }

        setNearMeStatus('Unable to detect nearest branch. Please select a pickup store manually.', true);
        return false;
    }

    function updateCategoryVisibility() {
        document.querySelectorAll('.menu-category').forEach((section) => {
            const items = Array.from(section.querySelectorAll('.menu-item'));
            const hasVisibleItems = items.some((item) => item.style.display !== 'none');
            section.style.display = hasVisibleItems ? '' : 'none';

            const sectionId = section.getAttribute('id');
            const navLink = document.querySelector(`.category-link[href="#${sectionId}"]`);
            if (navLink) {
                navLink.style.display = hasVisibleItems ? '' : 'none';
            }
        });
    }

    function applyMenuFilter(mode) {
        document.querySelectorAll('.menu-items-grid').forEach((grid) => {
            const items = Array.from(grid.querySelectorAll('.menu-item'));

            items.forEach((item) => {
                const haystack = normalizeMenuSearch(item.dataset.search || item.textContent || '');
                const matchesQuery = menuSearchQuery === '' || haystack.includes(menuSearchQuery);
                item.style.display = matchesQuery ? '' : 'none';
            });

            if (mode === 'best_top_seller') {
                items.forEach((item) => {
                    if (item.style.display === 'none') return;
                    const totalSold = parseInt(item.dataset.totalSold || '0', 10);
                    if (totalSold <= 0) {
                        item.style.display = 'none';
                    }
                });

                const visibleItems = items.filter((item) => item.style.display !== 'none');
                visibleItems.sort((a, b) => {
                    return parseInt(b.dataset.totalSold || '0', 10) - parseInt(a.dataset.totalSold || '0', 10);
                }).forEach((item) => grid.appendChild(item));
            } else {
                const sortedItems = [...items];

                if (mode === 'lowest_price') {
                    sortedItems.sort((a, b) => parseFloat(a.dataset.minPrice || '0') - parseFloat(b.dataset.minPrice || '0'));
                } else if (mode === 'highest_price') {
                    sortedItems.sort((a, b) => parseFloat(b.dataset.minPrice || '0') - parseFloat(a.dataset.minPrice || '0'));
                } else {
                    sortedItems.sort((a, b) => parseInt(a.dataset.defaultIndex || '0', 10) - parseInt(b.dataset.defaultIndex || '0', 10));
                }

                sortedItems.forEach((item) => grid.appendChild(item));
            }
        });

        updateCategoryVisibility();
    }

    if (menuSortFilter) {
        menuSortFilter.addEventListener('change', async function() {
            const selected = this.value;

            if (selected === 'near_me') {
                applyMenuFilter('default');
                const pickupOptionCard = document.querySelector('.delivery-option[data-option="pickup"]');
                const deliveryOptionCard = document.querySelector('.delivery-option[data-option="delivery"]');
                if (deliveryOptionCard) deliveryOptionCard.classList.remove('active');
                if (pickupOptionCard) pickupOptionCard.classList.add('active');
                await applyNearMeStoreSelection();
                openDeliveryModal();
                return;
            }

            applyMenuFilter(selected);
        });
    }

    if (menuSearchInput) {
        menuSearchInput.addEventListener('input', function () {
            menuSearchQuery = normalizeMenuSearch(this.value);
            applyMenuFilter(menuSortFilter ? menuSortFilter.value : 'default');
        });
    }

// View product details
document.addEventListener('click', function(e) {
    if (e.target.closest('.view-details-btn')) {
        const button = e.target.closest('.view-details-btn');
        currentProduct = {
            id: button.getAttribute('data-id'),
            product_id: button.getAttribute('data-product-id'), // String product_id
            name: button.getAttribute('data-name'),
            description: button.getAttribute('data-description'),
            image: button.getAttribute('data-image'),
            sizes: JSON.parse(button.getAttribute('data-sizes')),
            weights: JSON.parse(button.getAttribute('data-weights')),
            goodFor: JSON.parse(button.getAttribute('data-good-for')),
            sizePrices: JSON.parse(button.getAttribute('data-size-prices')),
            addons: JSON.parse(button.getAttribute('data-addons')),
            stock: parseInt(button.getAttribute('data-stock'))
        };
        
        showProductPreview(currentProduct);
    }
});
    
    function showProductPreview(product) {
        // Set product image
        const img = document.getElementById('previewProductImage');
        const placeholderText = encodeURIComponent(product.name);
        const resolvedImage = product.image || `https://via.placeholder.com/400x300?text=${placeholderText}`;
        img.src = resolvedImage;
        img.onerror = function() {
            this.src = `https://via.placeholder.com/400x300?text=${placeholderText}`;
        };
        
        // Set product info
        document.getElementById('previewProductName').textContent = product.name;
        document.getElementById('previewDescription').textContent = product.description;
        document.getElementById('summaryProduct').textContent = product.name;
        
        // Update quantity input max based on stock
        const qtyInput = document.querySelector('.qty-input');
        if (qtyInput) {
            qtyInput.max = product.stock;
            qtyInput.value = 1;
            
            // Add or update stock display
            let stockDisplay = document.getElementById('previewStockDisplay');
            if (!stockDisplay) {
                stockDisplay = document.createElement('div');
                stockDisplay.id = 'previewStockDisplay';
                stockDisplay.style.fontSize = '0.85rem';
                stockDisplay.style.color = '#666';
                stockDisplay.style.marginTop = '5px';
                document.querySelector('.quantity-selection').appendChild(stockDisplay);
            }
            stockDisplay.textContent = `${product.stock} units available`;
        }
        
        // Create size buttons
        const sizeButtons = document.getElementById('previewSizeButtons');
        sizeButtons.innerHTML = '';
        
        product.sizes.forEach((size, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'size-preview-btn' + (index === 0 ? ' active' : '');
            button.textContent = size;
            button.dataset.size = size;
            button.dataset.price = product.sizePrices[size];
            
            // Add weight and pax info to button
            const weightInfo = product.weights[size] ? ` | ${product.weights[size]}` : '';
            const paxInfo = product.goodFor[size] ? ` | ${product.goodFor[size]}` : '';
            
            if (weightInfo || paxInfo) {
                const infoSpan = document.createElement('span');
                infoSpan.className = 'size-info';
                infoSpan.textContent = weightInfo + paxInfo;
                button.appendChild(infoSpan);
            }
            
            button.addEventListener('click', function() {
                document.querySelectorAll('.size-preview-btn').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                updateOrderSummary();
            });
            
            sizeButtons.appendChild(button);
        });
        
        // Create addons checkboxes
        const addonsList = document.getElementById('previewAddonsList');
        addonsList.innerHTML = '';
        
        if (product.addons && product.addons.length > 0) {
            document.getElementById('previewAddonsSection').style.display = 'block';
            
            product.addons.forEach(addon => {
                const label = document.createElement('label');
                label.className = 'addon-checkbox';
                label.innerHTML = `
                    <input type="checkbox" value="${addon}">
                    <span>${addon}</span>
                `;
                label.querySelector('input').addEventListener('change', updateOrderSummary);
                addonsList.appendChild(label);
            });
        } else {
            document.getElementById('previewAddonsSection').style.display = 'none';
        }
        
        // Set initial price
        updateOrderSummary();
        
        // Show modal
        productPreviewModal.style.display = 'block';
        setTimeout(() => {
            productPreviewModal.classList.add('active');
        }, 10);
    }
    
    function updateOrderSummary() {
        const activeSizeBtn = document.querySelector('.size-preview-btn.active');
        if (!activeSizeBtn || !currentProduct) return;
        
        const size = activeSizeBtn.dataset.size;
        const unitPrice = parseFloat(activeSizeBtn.dataset.price);
        const quantity = parseInt(document.querySelector('.qty-input').value) || 1;
        
        // Get selected addons
        const selectedAddons = [];
        document.querySelectorAll('.addon-checkbox input:checked').forEach(checkbox => {
            selectedAddons.push(checkbox.value);
        });
        
        // Update display
        document.getElementById('previewPrice').textContent = `₱${unitPrice.toFixed(2)}`;
        document.getElementById('summarySize').textContent = size;
        document.getElementById('summaryAddons').textContent = selectedAddons.length > 0 ? selectedAddons.join(', ') : 'None';
        document.getElementById('summaryQuantity').textContent = quantity;
        document.getElementById('summaryUnitPrice').textContent = `₱${unitPrice.toFixed(2)}`;
        
        const total = unitPrice * quantity;
        document.getElementById('summaryTotal').textContent = `₱${total.toFixed(2)}`;
        
        // Update size weight info
        const weightInfoDiv = document.getElementById('sizeWeightInfo');
        let weightInfo = '';
        if (currentProduct.weights[size]) {
            weightInfo += `<div class="weight-info"><i class="fas fa-weight"></i> ${currentProduct.weights[size]}</div>`;
        }
        if (currentProduct.goodFor[size]) {
            weightInfo += `<div class="pax-info"><i class="fas fa-users"></i> ${currentProduct.goodFor[size]}</div>`;
        }
        weightInfoDiv.innerHTML = weightInfo;
    }
    
    // Quantity controls in preview modal
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('qty-minus') || e.target.classList.contains('qty-plus')) {
            const input = e.target.parentElement.querySelector('.qty-input');
            let value = parseInt(input.value) || 1;
            
            if (e.target.classList.contains('qty-minus')) {
                if (value > 1) {
                    input.value = value - 1;
                }
            } else {
                const maxStock = currentProduct ? currentProduct.stock : 20;
                if (value < maxStock) {
                    input.value = value + 1;
                }
            }
            
            updateOrderSummary();
        }
    });
    
    // Quantity input change
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('qty-input')) {
            let value = parseInt(e.target.value) || 1;
            const maxStock = currentProduct ? currentProduct.stock : 20;
            if (value < 1) value = 1;
            if (value > maxStock) value = maxStock;
            e.target.value = value;
            updateOrderSummary();
        }
    });
    
    // Close preview modal
    function closeProductPreview() {
        productPreviewModal.classList.remove('active');
        setTimeout(() => {
            productPreviewModal.style.display = 'none';
        }, 300);
    }
    
    previewClose.addEventListener('click', closeProductPreview);
    previewOverlay.addEventListener('click', closeProductPreview);
    
// Add to cart from preview modal
addToCartConfirm.addEventListener('click', async function() {
    if (!currentProduct) {
        console.error('No current product selected');
        return;
    }
    
    const activeSizeBtn = document.querySelector('.size-preview-btn.active');
    if (!activeSizeBtn) {
        console.error('No size selected');
        return;
    }
    
    const size = activeSizeBtn.dataset.size;
    const unitPrice = parseFloat(activeSizeBtn.dataset.price);
    const quantityInput = document.querySelector('.qty-input');
    const quantity = parseInt(quantityInput.value) || 1;
    
    console.log('Adding to cart:', {
        product: currentProduct.name,
        product_id: currentProduct.id,
        size: size,
        price: unitPrice,
        quantity: quantity
    });
    
    // Get selected addons
    const selectedAddons = [];
    document.querySelectorAll('.addon-checkbox input:checked').forEach(checkbox => {
        selectedAddons.push(checkbox.value);
    });
    
    try {
        console.log('Sending request to add_to_cart.php...');
        
        const response = await fetch('add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                'product_id': currentProduct.id.toString(), // Ensure it's a string
                'quantity': quantity.toString(),
                'size': size,
                'price': unitPrice.toString(),
                'addons': JSON.stringify(selectedAddons)
            })
        });
        
        console.log('Response received, status:', response.status);
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response:', text.substring(0, 200));
            throw new Error('Server returned non-JSON response');
        }
        
        const data = await response.json();
        console.log('Response data:', data);
        
        if (data.success) {
            // Update cart count
            document.getElementById('cartCount').textContent = data.cart_count;
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Added to Cart!',
                text: `${currentProduct.name} has been added to your cart.`,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500
            });
            
            // Update cart sidebar
            updateCartSidebar();
            
            // Open cart sidebar
            openCartSidebar();
            
            // Close preview modal
            closeProductPreview();
        } else {
            const message = (data.message || '').toLowerCase();
            const isStockRelated = message.includes('out of stock') || (message.includes('only') && message.includes('available'));

            if (isStockRelated) {
                Swal.fire({
                    icon: 'info',
                    title: 'Sorry for the inconvenience',
                    text: 'Sorry, the item selected is currently out of stock.',
                    confirmButtonColor: '#b3261e',
                    customClass: {
                        container: 'swal-preview-top'
                    }
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Unable to add item',
                    text: 'Sorry, we could not add this item to your cart right now. Please try again.',
                    confirmButtonColor: '#b3261e',
                    customClass: {
                        container: 'swal-preview-top'
                    }
                });
            }
        }
    } catch (error) {
        console.error('Add to cart error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Failed to add item to cart. Please check your connection and try again.',
            confirmButtonColor: '#b3261e',
            customClass: {
                container: 'swal-preview-top'
            }
        });
    }
});
    
    // Cart Sidebar Functions
    const cartSidebar = document.getElementById('cartSidebar');
    const cartOverlay = document.getElementById('cartOverlay');
    const cartToggleButtons = [document.getElementById('cartToggle'), document.getElementById('menuCartToggle')].filter(Boolean);
    const cartClose = document.getElementById('cartClose');
    
    function openCartSidebar() {
        cartSidebar.classList.add('active');
        cartOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeCartSidebar() {
        cartSidebar.classList.remove('active');
        cartOverlay.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
    
    cartToggleButtons.forEach(button => button.addEventListener('click', openCartSidebar));
    cartClose.addEventListener('click', closeCartSidebar);
    cartOverlay.addEventListener('click', closeCartSidebar);
    
    // Update cart sidebar
    async function updateCartSidebar() {
        try {
            const response = await fetch('get_cart.php');
            const data = await response.json();
            window.cartData = data;
            
            const cartItems = document.getElementById('cartItems');
            const cartEmpty = document.getElementById('cartEmpty');
            const cartFooter = document.getElementById('cartFooter');
            const cartCount = document.getElementById('cartCount');
            
            if (data.items && data.items.length > 0) {
                // Show cart items
                cartEmpty.style.display = 'none';
                cartItems.style.display = 'block';
                cartFooter.style.display = 'block';
                
                // Update cart count
                if (cartCount) {
                    cartCount.textContent = data.cart_count;
                }
                
                // Clear existing items
                cartItems.innerHTML = '';
                
                // Add items to cart
                data.items.forEach((item, index) => {
                    const cartItem = document.createElement('div');
                    cartItem.className = 'cart-item';
                    cartItem.dataset.index = index;
                    cartItem.innerHTML = `
                        <div class="cart-item-image">
                            <img src="images/menu/${item.image || 'default.jpg'}" alt="${item.name}" 
                                 onerror="this.src='https://via.placeholder.com/80x80?text=Lechon'">
                        </div>
                        <div class="cart-item-details">
                            <div class="cart-item-name">${item.name}</div>
                            ${item.size !== 'Regular' ? `<div class="cart-item-size">Size: ${item.size}</div>` : ''}
                            <div class="cart-item-price">₱${parseFloat(item.price).toFixed(2)}</div>
                            ${item.addons && item.addons.length > 0 ? 
                                `<div class="cart-item-addons">Add-ons: ${item.addons.join(', ')}</div>` : ''}
                            <div class="cart-item-quantity">
                                <button class="qty-decrease" data-index="${index}">-</button>
                                <span>${item.quantity}</span>
                                <button class="qty-increase" data-index="${index}">+</button>
                            </div>
                        </div>
                        <div class="cart-item-actions">
                            <div class="cart-item-total">₱${(item.price * item.quantity).toFixed(2)}</div>
                            <button class="cart-item-remove" data-index="${index}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                    cartItems.appendChild(cartItem);
                });
                
                // Update totals
                document.getElementById('cartSubtotal').textContent = `₱${data.subtotal.toFixed(2)}`;                
                document.getElementById('cartTotal').textContent = `₱${data.subtotal.toFixed(2)}`;
                
                // Enable checkout button
                document.getElementById('checkoutBtn').disabled = false;
            } else {
                // Empty cart
                cartEmpty.style.display = 'block';
                cartItems.style.display = 'none';
                cartFooter.style.display = 'none';
                
                if (cartCount) {
                    cartCount.textContent = '0';
                }
                
                // Disable checkout button
                document.getElementById('checkoutBtn').disabled = true;
            }
        } catch (error) {
            console.error('Error updating cart sidebar:', error);
        }
    }
    
    // Cart item quantity controls
    document.addEventListener('click', async function(e) {
        if (e.target.closest('.qty-decrease') || e.target.closest('.qty-increase') || e.target.closest('.cart-item-remove')) {
            const button = e.target.closest('.qty-decrease, .qty-increase, .cart-item-remove');
            const index = button.getAttribute('data-index');
            const action = button.classList.contains('qty-decrease') ? 'decrease' : 
                          button.classList.contains('qty-increase') ? 'increase' : 'remove';
            
            try {
                const response = await fetch('update_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        'index': index,
                        'action': action
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    updateCartSidebar();
                    
                    // Show notification
                    Swal.fire({
                        icon: 'success',
                        title: action === 'remove' ? 'Removed!' : 'Updated!',
                        text: action === 'remove' ? 'Item removed from cart' : 'Cart updated',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
    });
    
    // Clear cart
    document.getElementById('clearCart').addEventListener('click', async function() {
        Swal.fire({
            title: 'Clear Cart?',
            text: 'Are you sure you want to clear your entire cart?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#b3261e',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, clear cart',
            cancelButtonText: 'Cancel'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const response = await fetch('update_cart.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            'action': 'clear'
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        updateCartSidebar();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Cart Cleared!',
                            text: 'Your cart has been cleared.',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500
                        });
                    }
                } catch (error) {
                    console.error('Error:', error);
                }
            }
        });
    });
    
    // Checkout button
    document.getElementById('checkoutBtn').addEventListener('click', function() {
        if (window.cartData && window.cartData.cart_count > 0) {
            window.location.href = 'checkout.php';
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Cart is empty',
                text: 'Please add items to your cart before checkout.',
                confirmButtonColor: '#b3261e'
            });
        }
    });
    
    // Close modals with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            // closeProductPreview(); // This is handled by its own function now
            closeCartSidebar();
        }
    });
    
    // Initialize cart sidebar
    updateCartSidebar();
});
</script>

<style>
/* Menu Page Styles */
:root {
    --primary-color: #b3261e;
    --primary-dark: #8f261a;
    --secondary-color: #ef6b2e;
    --text-main: #2d3436;
    --text-light: #636e72;
    --bg-light: #f8f9fa;
    --card-radius: 16px;
    --motion-ease: cubic-bezier(.22, 1, .36, 1);
    --motion-fast: .22s;
    --motion-base: .28s;
    --motion-slow: .36s;
    --transition: all var(--motion-base) var(--motion-ease);
    --transition-fast: all var(--motion-fast) var(--motion-ease);
    --transition-lift: transform var(--motion-fast) var(--motion-ease), box-shadow var(--motion-fast) var(--motion-ease), border-color var(--motion-fast) var(--motion-ease), background-color var(--motion-fast) var(--motion-ease), color var(--motion-fast) var(--motion-ease);
    --transition-fade: transform var(--motion-base) var(--motion-ease), opacity var(--motion-base) var(--motion-ease);
    --shadow-sm: 0 4px 6px rgba(0,0,0,0.05);
    --shadow-md: 0 10px 20px rgba(0,0,0,0.08);
    --shadow-hover: 0 20px 40px rgba(0,0,0,0.12);
}

.page-header {
    background: linear-gradient(135deg, rgba(0,0,0,0.85), rgba(0,0,0,0.7)), url('images/menu-bg.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    color: white;
    text-align: center;
    padding: 160px 20px 100px;
    position: relative;
    margin-bottom: -50px; /* Overlap effect */
    z-index: 1;
}

.page-header h1 {
    font-size: 3.5rem;
    font-weight: 800;
    margin-bottom: 15px;
    color: white;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
    letter-spacing: -1px;
}

.page-header p {
    font-size: 1.2rem;
    opacity: 0.9;
    max-width: 600px;
    margin: 0 auto;
    font-weight: 300;
}

/* Category Navigation */
.category-nav {
    background-color: rgba(255, 255, 255, 0.95);
    padding: 15px 20px;
    border-radius: 100px; /* Pill shape container */
    box-shadow: var(--shadow-md);
    margin: 0 auto 50px;
    max-width: 1200px;
    position: sticky;
    top: calc(var(--site-header-offset, 92px) + 10px);
    z-index: 99;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
}

.menu-filter-bar {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 15px;
    margin-bottom: 30px;
}

.menu-search-field {
    min-width: min(100%, 360px);
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 0 14px;
    min-height: 44px;
    border: 1px solid #e7d1bf;
    border-radius: 999px;
    background: #fff;
}

.menu-search-field i {
    color: #7e3a2b;
    font-size: 0.9rem;
}

.menu-search-field input {
    width: 100%;
    border: none;
    background: transparent;
    outline: none;
    font-size: 0.92rem;
    color: var(--text-main);
}

.menu-filter-bar label {
    font-weight: 500;
    color: var(--text-light);
    margin: 0;
}

.menu-filter-bar select {
    min-width: 200px;
    border: 1px solid #e0e0e0;
    border-radius: 50px;
    padding: 10px 20px;
    font-size: 0.9rem;
    color: var(--text-main);
    background-color: #fff;
    cursor: pointer;
    transition: var(--transition);
    outline: none;
}

.menu-filter-bar select:hover,
.menu-filter-bar select:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(179, 38, 30, 0.1);
}

.category-list {
    display: flex;
    justify-content: center; /* Center items */
    overflow-x: auto;
    gap: 10px;
    padding: 10px 0;
    -ms-overflow-style: none;  /* IE and Edge */
    scrollbar-width: none;  /* Firefox */
}

.category-list::-webkit-scrollbar {
    display: none;
}

.category-link {
    white-space: nowrap;
    padding: 10px 25px;
    background-color: transparent;
    color: var(--text-light);
    text-decoration: none;
    border-radius: 50px;
    font-weight: 500;
    transition: var(--transition);
    border: 1px solid transparent;
    font-size: 0.95rem;
}

.category-link:hover,
.category-link.active {
    background-color: var(--primary-color);
    color: white;
    box-shadow: 0 4px 10px rgba(179, 38, 30, 0.3);
}

/* Menu Categories */
.menu-category {
    margin-bottom: 80px;
    scroll-margin-top: 180px;
}

.category-title {
    color: var(--text-main);
    font-size: 2.2rem;
    margin-bottom: 40px;
    padding-left: 20px;
    border-left: 5px solid var(--primary-color);
    font-weight: 700;
    position: relative;
}

.menu-items-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 30px;
}

.menu-item {
    background-color: white;
    border-radius: var(--card-radius);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    border: 1px solid rgba(0,0,0,0.05);
    display: flex;
    flex-direction: column;
    position: relative;
}

.menu-item:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-hover);
    border-color: rgba(0,0,0,0);
}

.item-image {
    position: relative;
    height: 240px;
    overflow: hidden;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform calc(var(--motion-base) + .24s) var(--motion-ease);
}

.menu-item:hover .item-image img {
    transform: scale(1.08);
}

.item-price-tag {
    position: absolute;
    bottom: 15px;
    right: 0;
    background: white;
    color: var(--primary-color);
    padding: 8px 15px 8px 20px;
    border-radius: 20px 0 0 20px;
    font-weight: 700;
    font-size: 1.1rem;
    box-shadow: -2px 4px 10px rgba(0,0,0,0.1);
}

.top-seller-badge {
    position: absolute;
    top: 15px;
    left: 15px;
    background: var(--secondary-color);
    color: white;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    padding: 6px 10px;
    border-radius: 6px;
    box-shadow: 0 4px 10px rgba(255, 152, 0, 0.4);
    z-index: 2;
}

.item-content {
    padding: 25px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

.item-content h3 {
    color: var(--text-main);
    margin-bottom: 10px;
    font-size: 1.3rem;
    font-weight: 700;
    line-height: 1.3;
}

.item-rating {
    margin-bottom: 15px;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

.item-description {
    color: var(--text-light);
    margin-bottom: 20px;
    line-height: 1.6;
    font-size: 0.9rem;
    flex-grow: 1;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.item-specs {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    padding: 12px 15px;
    background-color: rgba(0,0,0,0.03);
    border-radius: 10px;
    font-size: 0.85rem;
}

.item-specs .spec {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--text-main);
    font-weight: 500;
}

.item-specs .spec i {
    color: var(--primary-color);
    opacity: 0.8;
}

.size-options {
    margin-bottom: 15px;
}

.size-options label,
.addon-options label {
    display: block;
    margin-bottom: 8px;
    color: var(--text-main);
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.size-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.size-btn {
    padding: 6px 14px;
    background-color: white;
    border: 1px solid #e0e0e0;
    border-radius: 50px;
    color: var(--text-light);
    cursor: pointer;
    transition: var(--transition);
    font-size: 0.85rem;
    font-weight: 500;
}

.size-btn:hover {
    border-color: var(--primary-color);
    color: var(--primary-color);
    background-color: rgba(179, 38, 30, 0.05);
}

.addon-options {
    margin-bottom: 20px;
}

.addon-item {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    color: #666;
    font-size: 0.9rem;
    padding: 5px 0;
}

.addon-item i {
    color: #4CAF50;
    font-size: 0.9rem;
}

.item-actions {
    margin-top: auto;
}

.item-actions .btn-primary {
    width: 100%;
    padding: 14px;
    font-size: 1rem;
    font-weight: 600;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    border: none;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 4px 15px rgba(179, 38, 30, 0.3);
}

.item-actions .btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(179, 38, 30, 0.5);
}

.item-actions .btn-primary:disabled {
    background: #e0e0e0;
    color: #9e9e9e;
    cursor: not-allowed;
    box-shadow: none;
    transform: none;
}

.item-unavailable .item-image img {
    filter: grayscale(100%);
}

.item-sold-out-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(255, 255, 255, 0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    pointer-events: none;
}

.item-sold-out-overlay span {
    background-color: white;
    color: var(--primary-color);
    padding: 10px 25px;
    border-radius: 50px;
    font-weight: 800;
    font-size: 1.4rem;
    text-transform: uppercase;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

/* Product Preview Modal */
.product-preview-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 2000;
}

.product-preview-modal.active {
    display: block;
}

.preview-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.7);
    z-index: 2001;
}

.preview-modal-content {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) scale(0.9);
    width: 90%;
    max-width: 900px;
    max-height: 90vh;
    background-color: white;
    border-radius: 20px;
    overflow: hidden;
    z-index: 2002;
    opacity: 0;
    transition: var(--transition-fade);
}

.product-preview-modal.active .preview-modal-content {
    transform: translate(-50%, -50%) scale(1);
    opacity: 1;
}

.preview-close {
    position: absolute;
    top: 20px;
    right: 20px;
    background-color: white;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    font-size: 1.5rem;
    color: var(--text-main);
    cursor: pointer;
    z-index: 10;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: var(--transition);
}

.preview-close:hover {
    background-color: var(--primary-color);
    color: white;
}

.preview-body {
    display: flex;
    height: 100%;
    max-height: 80vh;
}

.preview-image {
    flex: 1;
    background-color: #f5f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.preview-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-details {
    flex: 1;
    padding: 40px;
    overflow-y: auto;
}

.preview-details h3 {
    color: var(--text-main);
    font-size: 1.8rem;
    margin-bottom: 15px;
    font-weight: 700;
}

.preview-description {
    color: #666;
    margin-bottom: 25px;
    line-height: 1.6;
}

.preview-price-section {
    margin-bottom: 30px;
    padding: 20px;
    background-color: #f9f9f9;
    border-radius: 10px;
}

.preview-price-section h4 {
    color: var(--text-main);
    font-size: 1.3rem;
    margin-bottom: 15px;
}

.price-amount {
    color: var(--primary-color);
    font-weight: 700;
    font-size: 1.5rem;
}

.size-weight-info {
    margin-top: 15px;
}

.size-weight-info .weight-info,
.size-weight-info .pax-info {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    color: #555;
    font-size: 0.95rem;
}

.size-weight-info i {
    color: var(--primary-color);
    width: 20px;
}

.preview-options {
    margin-bottom: 30px;
}

.size-selection,
.addons-selection,
.quantity-selection {
    margin-bottom: 25px;
}

.size-selection label,
.addons-selection label,
.quantity-selection label {
    display: block;
    margin-bottom: 12px;
    color: var(--text-main);
    font-weight: 600;
    font-size: 1rem;
}

.size-preview-btn {
    padding: 12px 20px;
    background-color: white;
    border: 1px solid #ddd;
    border-radius: 12px;
    color: var(--text-main);
    cursor: pointer;
    transition: var(--transition);
    font-weight: 500;
    text-align: left;
    margin-right: 10px;
    margin-bottom: 10px;
    display: inline-flex;
    flex-direction: column;
}

.size-preview-btn:hover,
.size-preview-btn.active {
    background-color: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
    box-shadow: 0 4px 10px rgba(179, 38, 30, 0.2);
}

.size-preview-btn .size-info {
    font-size: 0.85rem;
    opacity: 0.8;
    margin-top: 5px;
}

.addons-list {
    max-height: 150px;
    overflow-y: auto;
    padding-right: 10px;
}

.addon-checkbox {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
    padding: 10px;
    background-color: #f9f9f9;
    border-radius: 6px;
    cursor: pointer;
    transition: background-color var(--motion-fast) var(--motion-ease);
}

.addon-checkbox:hover {
    background-color: #f0f0f0;
}

.addon-checkbox input {
    width: 18px;
    height: 18px;
}

.addon-checkbox span {
    color: #555;
    font-size: 0.95rem;
}

.quantity-control {
    display: flex;
    align-items: center;
    border: 2px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    width: 150px;
}

.quantity-control button {
    width: 45px;
    height: 45px;
    background-color: #f8f9fa;
    border: none;
    color: #333;
    font-size: 1.2rem;
    cursor: pointer;
    transition: background-color var(--motion-fast) var(--motion-ease);
}

.quantity-control button:hover {
    background-color: #e9ecef;
}

.quantity-control input {
    width: 60px;
    height: 45px;
    border: none;
    text-align: center;
    font-size: 1.1rem;
    font-weight: 600;
    color: #333;
}

.order-summary {
    background-color: #f5f5f5;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
}

.order-summary h4 {
    color: var(--text-main);
    margin-bottom: 20px;
    font-size: 1.2rem;
}

.summary-details p {
    margin-bottom: 10px;
    color: #555;
    display: flex;
    justify-content: space-between;
}

.summary-details .summary-total {
    font-weight: 700;
    color: var(--text-main);
    font-size: 1.2rem;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px solid #ddd;
}

.add-to-cart-confirm {
    width: 100%;
    padding: 16px;
    font-size: 1.1rem;
    font-weight: 600;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    border: none;
    color: white;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: 0 6px 20px rgba(179, 38, 30, 0.3);
}

.add-to-cart-confirm:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(179, 38, 30, 0.5);
}

/* Delivery Modal */
.delivery-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 2000;
}

.delivery-modal.active {
    display: block;
}

.delivery-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.7);
    z-index: 2001;
}

.delivery-modal-content {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) scale(0.9);
    width: 90%;
    max-width: 600px;
    background-color: white;
    border-radius: 16px;
    padding: 40px;
    z-index: 2002;
    opacity: 0;
    transition: var(--transition-fade);
}

.delivery-modal.active .delivery-modal-content {
    transform: translate(-50%, -50%) scale(1);
    opacity: 1;
}

.delivery-close {
    position: absolute;
    top: 20px;
    right: 20px;
    background: none;
    border: none;
    font-size: 1.8rem;
    color: #666;
    cursor: pointer;
    transition: color var(--motion-fast) var(--motion-ease);
}

.delivery-close:hover {
    color: var(--primary-color);
}

.delivery-modal-content h3 {
    color: var(--text-main);
    font-size: 1.8rem;
    margin-bottom: 30px;
    text-align: center;
}

.delivery-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.delivery-option {
    padding: 25px;
    border: 2px solid #eee;
    border-radius: 12px;
    cursor: pointer;
    transition: var(--transition);
    text-align: center;
}

.delivery-option:hover,
.delivery-option.active {
    border-color: var(--primary-color);
    background-color: #fff5f5;
}

.delivery-option i {
    font-size: 2.5rem;
    color: var(--primary-color);
    margin-bottom: 15px;
}

.btn-near-me {
    margin-bottom: 12px;
}

.near-me-status {
    margin: 5px 0 14px;
    font-size: 0.85rem;
    color: #1f7a1f;
    min-height: 18px;
}

.near-me-status.error {
    color: var(--primary-color);
}

.delivery-option h4 {
    color: #333;
    margin-bottom: 10px;
    font-size: 1.3rem;
}

.delivery-option p {
    color: #666;
    font-size: 0.95rem;
}

.store-locations {
    margin-top: 20px;
    text-align: left;
}

.store-location {
    margin-bottom: 15px;
    padding: 15px;
    background-color: #f9f9f9;
    border-radius: 8px;
}

.store-location input {
    margin-right: 10px;
}

.store-location label {
    cursor: pointer;
    display: block;
}

.store-location strong {
    color: #333;
    display: block;
    margin-bottom: 5px;
}

.store-location p {
    color: #666;
    font-size: 0.9rem;
    margin: 5px 0;
}

.delivery-locations {
    margin-top: 20px;
    text-align: left;
}

.delivery-locations label {
    display: block;
    margin-bottom: 10px;
    color: #333;
    font-weight: 600;
}

.delivery-locations select {
    width: 100%;
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    margin-bottom: 15px;
}

.delivery-fee-info {
    padding: 15px;
    background-color: #f0f7ff;
    border-radius: 8px;
    color: #1976d2;
    font-weight: 600;
}

.delivery-summary {
    background-color: #f9f9f9;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.delivery-summary h4 {
    color: #333;
    margin-bottom: 20px;
    font-size: 1.2rem;
}

.delivery-summary .summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    color: #555;
}

.delivery-summary .summary-row.total {
    font-weight: 700;
    color: #333;
    font-size: 1.2rem;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px solid #ddd;
}

.delivery-modal-content .btn-primary {
    width: 100%;
    padding: 16px;
    font-size: 1.1rem;
    font-weight: 600;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    border: none;
    color: white;
    cursor: pointer;
    transition: var(--transition);
}

.delivery-modal-content .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(179, 38, 30, 0.4);
}

/* Cart Sidebar */
.cart-sidebar {
    position: fixed;
    top: 0;
    right: -450px;
    width: 100%;
    max-width: 450px;
    height: 100vh;
    background-color: white;
    box-shadow: -5px 0 25px rgba(0,0,0,0.15);
    z-index: 1003;
    transition: right var(--motion-slow) var(--motion-ease);
    display: flex;
    flex-direction: column;
}

.cart-sidebar.active {
    right: 0;
}

.cart-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    z-index: 1002;
    display: none;
}

.cart-overlay.active {
    display: block;
}

.cart-header {
    padding: 25px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background-color: #f8f9fa;
}

.cart-header h3 {
    margin: 0;
    color: var(--text-main);
    font-size: 1.4rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.cart-close {
    background: none;
    border: none;
    font-size: 1.8rem;
    color: #666;
    cursor: pointer;
    padding: 5px;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: var(--transition-fast);
}

.cart-close:hover {
    background-color: #e9ecef;
    color: var(--primary-color);
}

.cart-body {
    flex: 1;
    overflow-y: auto;
    padding: 25px;
}

.cart-empty {
    text-align: center;
    padding: 60px 25px;
    color: #666;
}

.cart-empty i {
    font-size: 4rem;
    margin-bottom: 25px;
    color: #ddd;
}

.cart-empty p {
    margin-bottom: 25px;
    font-size: 1.1rem;
}

.cart-empty .btn-primary {
    padding: 12px 30px;
    border-radius: 8px;
}

.cart-item {
    display: flex;
    gap: 20px;
    padding: 20px 0;
    border-bottom: 1px solid #eee;
}

.cart-item:last-child {
    border-bottom: none;
}

.cart-item-image {
    width: 90px;
    height: 90px;
    background-color: #f5f5f5;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
}

.cart-item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cart-item-details {
    flex: 1;
}

.cart-item-name {
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    font-size: 1.1rem;
}

.cart-item-size {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 5px;
}

.cart-item-price {
    color: var(--primary-color);
    font-weight: 600;
    margin-bottom: 10px;
    font-size: 1rem;
}

.cart-item-addons {
    color: #888;
    font-size: 0.85rem;
    margin-bottom: 15px;
}

.cart-item-quantity {
    display: flex;
    align-items: center;
    gap: 15px;
}

.cart-item-quantity button {
    width: 30px;
    height: 30px;
    background-color: #f8f9fa;
    border: 2px solid #ddd;
    border-radius: 6px;
    color: #333;
    cursor: pointer;
    font-weight: bold;
    transition: var(--transition-fast);
}

.cart-item-quantity button:hover {
    background-color: #e9ecef;
    border-color: var(--primary-color);
}

.cart-item-quantity span {
    font-weight: 600;
    min-width: 30px;
    text-align: center;
}

.cart-item-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: space-between;
}

.cart-item-total {
    font-weight: 700;
    color: var(--primary-color);
    font-size: 1.1rem;
}

.cart-item-remove {
    background: none;
    border: none;
    color: #dc3545;
    cursor: pointer;
    font-size: 1.2rem;
    padding: 5px;
    border-radius: 6px;
    transition: background-color var(--motion-fast) var(--motion-ease);
}

.cart-item-remove:hover {
    background-color: #ffebee;
}

.cart-footer {
    padding: 25px;
    border-top: 1px solid #eee;
    background-color: #f8f9fa;
}

.order-type-selection {
    margin-bottom: 25px;
    padding: 20px;
    background-color: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.order-type-selection h4 {
    color: #333;
    margin-bottom: 15px;
    font-size: 1.1rem;
}

.order-type-buttons {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.order-type-btn {
    flex: 1;
    padding: 15px;
    background-color: white;
    border: 2px solid #ddd;
    border-radius: 8px;
    color: #666;
    cursor: pointer;
    transition: var(--transition-fast);
    font-weight: 600;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.order-type-btn:hover,
.order-type-btn.active {
    background-color: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}

.order-type-btn i {
    font-size: 1.3rem;
}

.order-type-details {
    padding: 15px;
    background-color: #f0f7ff;
    border-radius: 8px;
    color: #1976d2;
    font-size: 0.95rem;
}

.order-type-details p {
    margin: 5px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.order-type-details i {
    width: 20px;
}

.cart-summary {
    margin-bottom: 25px;
}

.cart-summary .summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    color: #555;
    font-size: 1rem;
}

.cart-summary .summary-row.total {
    font-weight: 700;
    color: #333;
    font-size: 1.3rem;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px solid #ddd;
}

.cart-actions {
    display: flex;
    gap: 15px;
}

.cart-actions .btn-secondary,
.cart-actions .btn-primary {
    flex: 1;
    padding: 16px;
    text-align: center;
    font-weight: 600;
    border-radius: 8px;
    cursor: pointer;
    transition: var(--transition-lift);
}

.cart-actions .btn-secondary {
    background-color: #6c757d;
    color: white;
    border: none;
}

.cart-actions .btn-secondary:hover {
    background-color: #5a6268;
    transform: translateY(-2px);
}

.cart-actions .btn-primary {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    border: none;
}

.cart-actions .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(179, 38, 30, 0.4);
}

.cart-actions .btn-primary:disabled {
    background: #cccccc;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

/* Cart Toggle Button */
.cart-toggle-btn {
    position: fixed;
    bottom: <?php echo (isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer') ? '170px' : '90px'; ?>;
    right: 30px;
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    border: none;
    border-radius: 50%;
    box-shadow: 0 8px 25px rgba(179, 38, 30, 0.5);
    cursor: pointer;
    z-index: 1001;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    transition: var(--transition);
}

.cart-toggle-btn:hover {
    transform: scale(1.1) translateY(-5px) rotate(5deg);
    box-shadow: 0 15px 35px rgba(179, 38, 30, 0.6);
}

.cart-toggle-btn::after {
    content: attr(data-tooltip);
    position: absolute;
    right: 110%;
    top: 50%;
    transform: translateY(-50%);
    background-color: rgba(0,0,0,0.8);
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 12px;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all var(--motion-base) var(--motion-ease);
    pointer-events: none;
    font-weight: normal;
}

.cart-toggle-btn:hover::after {
    opacity: 1;
    visibility: visible;
    right: 120%;
}

.cart-count-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background-color: var(--secondary-color);
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    font-weight: 700;
    box-shadow: 0 3px 10px rgba(255, 152, 0, 0.4);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .menu-items-grid {
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    }
    
    .preview-body {
        flex-direction: column;
        max-height: 90vh;
    }
    
    .preview-image {
        height: 250px;
    }
}

@media (max-width: 992px) {
    .category-nav {
        margin: 30px 0;
        top: calc(var(--site-header-offset, 82px) + 8px);
    }
    
    .delivery-options {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .page-header {
        padding: 100px 20px 60px;
    }
    
    .page-header h1 {
        font-size: 2.2rem;
    }
    
    .menu-items-grid {
        grid-template-columns: 1fr;
    }

    .menu-filter-bar {
        flex-direction: column;
        align-items: stretch;
    }

    .menu-filter-bar select {
        min-width: 100%;
    }

    .menu-search-field {
        width: 100%;
    }
    
    .cart-sidebar {
        width: 100%;
        max-width: none;
        right: -100%;
    }
    
    .preview-modal-content {
        width: 95%;
        max-height: 95vh;
    }
    
    .delivery-modal-content {
        width: 95%;
        padding: 30px 20px;
    }
    
    .cart-toggle-btn {
        bottom: <?php echo (isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer') ? '165px' : '90px'; ?>;
        right: 30px;
        width: 60px;
        height: 60px;
        font-size: 1.3rem;
    }
    
    .cart-count-badge {
        width: 24px;
        height: 24px;
        font-size: 0.7rem;
    }
}

@media (max-width: 576px) {
    .page-header h1 {
        font-size: 1.8rem;
    }
    
    .category-title {
        font-size: 1.6rem;
    }
    
    .item-actions {
        flex-direction: column;
    }
    
    .item-actions .btn-primary {
        width: 100%;
    }
    
    .preview-details {
        padding: 25px;
    }
    
    .cart-actions {
        flex-direction: column;
    }
    
    .cart-actions .btn-secondary,
    .cart-actions .btn-primary {
        width: 100%;
    }
}

/* Modern Food Menu Refresh */
:root {
    --menu-red: #b3261e;
    --menu-orange: #ef6b2e;
    --menu-cream: #fff8ef;
    --menu-card: #ffffff;
    --menu-ink: #2a211d;
    --menu-muted: #7a6c63;
    --menu-border: #efddcd;
    --menu-shadow: 0 16px 34px rgba(74, 32, 20, 0.12);
}

body {
    background:
        radial-gradient(circle at 5% 0%, rgba(239, 107, 46, 0.12), transparent 32%),
        radial-gradient(circle at 95% 12%, rgba(179, 38, 30, 0.12), transparent 30%),
        var(--menu-cream);
}

.page-header {
    margin-bottom: 0;
    padding: 132px 20px 88px;
    background:
        linear-gradient(128deg, rgba(17, 11, 8, 0.86), rgba(45, 22, 14, 0.72)),
        url('images/faq-bg.jpg') center/cover no-repeat;
}

.page-header h1 {
    letter-spacing: -0.03em;
}

.page-header p {
    color: #f7e6d7;
}

.menu-section {
    background: linear-gradient(180deg, #fffaf3 0%, #fff 100%);
    padding-top: 45px;
}

.category-nav {
    top: calc(var(--site-header-offset, 92px) + 10px);
    background: rgba(255, 255, 255, 0.92);
    border: 1px solid var(--menu-border);
    border-radius: 16px;
    box-shadow: 0 12px 26px rgba(74, 32, 20, 0.09);
    backdrop-filter: blur(8px);
}

.category-link {
    border-radius: 999px;
    border: 1px solid #ebd4c1;
    color: #7e3a2b;
    background: #fff;
    font-weight: 600;
}

.category-link.active,
.category-link:hover {
    background: linear-gradient(135deg, var(--menu-red), var(--menu-orange));
    border-color: transparent;
    color: #fff;
}

.menu-filter-bar {
    background: #fff;
    border: 1px solid var(--menu-border);
    border-radius: 16px;
    box-shadow: 0 10px 24px rgba(74, 32, 20, 0.08);
    padding: 12px 16px;
}

.menu-search-field {
    border-color: #e8d5c5;
    box-shadow: inset 0 1px 0 rgba(255,255,255,0.5);
}

.menu-filter-bar label {
    color: var(--menu-ink);
    font-weight: 700;
}

.menu-filter-bar select {
    border: 1px solid #e8d5c5;
    border-radius: 10px;
}

.menu-category {
    margin-bottom: 40px;
}

.category-title {
    color: var(--menu-ink);
    letter-spacing: -0.01em;
}

.menu-item {
    border: 1px solid var(--menu-border);
    border-radius: 20px;
    overflow: hidden;
    background: var(--menu-card);
    box-shadow: var(--menu-shadow);
    transition: var(--transition-lift);
}

.menu-item:hover {
    transform: translateY(-8px);
    box-shadow: 0 22px 40px rgba(74, 32, 20, 0.16);
}

.item-image {
    background: #351a12;
}

.item-price-tag {
    background: linear-gradient(135deg, var(--menu-red), var(--menu-orange));
    box-shadow: 0 8px 20px rgba(179, 38, 30, 0.34);
}

.top-seller-badge {
    background: #ffe8d2;
    color: #932d1f;
}

.item-content h3,
.item-rating {
    color: var(--menu-ink);
}

.item-description,
.spec span,
.review-count,
.addon-item {
    color: var(--menu-muted);
}

.item-specs .spec {
    background: #fff5e8;
    border: 1px solid #f0dbc7;
    border-radius: 10px;
}

.size-btn {
    border-radius: 999px;
    border: 1px solid #e7cebb;
}

.size-btn.active,
.size-btn:hover {
    background: #fff0e1;
    border-color: #d79d78;
    color: #8f2f20;
}

.item-actions .btn-primary,
.add-to-cart-confirm,
.cart-actions .btn-primary {
    background: linear-gradient(135deg, var(--menu-red), var(--menu-orange));
    border: none;
    box-shadow: 0 12px 26px rgba(179, 38, 30, 0.26);
}

.item-actions .btn-primary:hover,
.add-to-cart-confirm:hover,
.cart-actions .btn-primary:hover {
    box-shadow: 0 16px 32px rgba(179, 38, 30, 0.33);
}

.preview-modal-content,
.delivery-modal-content,
.cart-sidebar {
    border: 1px solid var(--menu-border);
    border-radius: 20px;
    box-shadow: 0 20px 45px rgba(74, 32, 20, 0.2);
}

.swal-preview-top {
    z-index: 5000 !important;
}

.preview-details,
.cart-footer {
    background: #fffaf5;
}

.cart-header {
    background: linear-gradient(130deg, #fff4e9, #ffe7d3);
    border-bottom: 1px solid var(--menu-border);
}

.cart-body {
    background: #fff;
}

.cart-item {
    border: 1px solid #efddcd;
    border-radius: 12px;
    background: #fffaf5;
}

.cart-toggle-btn {
    background: linear-gradient(135deg, var(--menu-red), var(--menu-orange));
}

.cart-count-badge {
    background: #233f32;
}

@media (max-width: 768px) {
    .page-header {
        padding-top: 108px;
        padding-bottom: 62px;
    }

    .category-nav {
        top: calc(var(--site-header-offset, 78px) + 8px);
        border-radius: 12px;
    }
}

/* Landing Rhythm Sync */
:root {
    --rhythm-xl: 36px;
    --rhythm-lg: 28px;
    --rhythm-md: 20px;
    --rhythm-sm: 14px;
    --rhythm-card-radius: 24px;
    --rhythm-soft-radius: 18px;
}

.page-header h1 {
    font-size: clamp(2.35rem, 4.2vw, 3.6rem);
    line-height: 1.02;
    letter-spacing: -0.035em;
}

.page-header p {
    font-size: 1.02rem;
    max-width: 760px;
    line-height: 1.72;
}

.menu-section {
    padding-top: var(--rhythm-lg);
    padding-bottom: calc(var(--rhythm-lg) + 18px);
}

.category-nav {
    margin-bottom: var(--rhythm-lg);
    padding: 12px 16px;
    border-radius: var(--rhythm-soft-radius);
}

.menu-filter-bar {
    margin-bottom: var(--rhythm-md);
    gap: 12px;
}

.menu-filter-bar select {
    min-height: 44px;
    border-radius: 12px;
}

.menu-category {
    margin-bottom: var(--rhythm-lg);
}

.category-title {
    margin-bottom: var(--rhythm-md);
    font-size: clamp(1.8rem, 2.4vw, 2.5rem);
    padding-left: 14px;
    border-left-width: 4px;
}

.menu-items-grid {
    gap: 22px;
}

.menu-item {
    border-radius: var(--rhythm-card-radius);
}

.item-content {
    padding: var(--rhythm-md);
}

.item-content h3 {
    font-size: 1.2rem;
    line-height: 1.3;
}

.item-description {
    font-size: 0.93rem;
    line-height: 1.62;
}

.item-actions .btn-primary,
.add-to-cart-confirm,
.cart-actions .btn-primary,
.cart-actions .btn-secondary {
    min-height: 46px;
    border-radius: 12px;
}

.preview-modal-content,
.delivery-modal-content,
.cart-sidebar {
    border-radius: var(--rhythm-card-radius);
}

@media (max-width: 768px) {
    .menu-section {
        padding-top: 22px;
    }

    .menu-items-grid {
        gap: 16px;
    }

    .menu-item {
        border-radius: 20px;
    }
}

/* Compact Storefront Header */
.storefront-header {
    margin: 0;
    padding: 18px 0 14px;
    background: linear-gradient(180deg, #fffaf3 0%, #fff6ea 100%);
    border-bottom: 1px solid var(--menu-border);
    color: var(--menu-ink);
    text-align: left;
}

.store-breadcrumb {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 14px;
    font-size: 0.94rem;
}

.store-breadcrumb a {
    color: #5f3a2c;
    text-decoration: none;
    font-weight: 600;
}

.store-breadcrumb a:hover {
    color: var(--menu-red);
}

.store-breadcrumb .breadcrumb-sep {
    color: #a68b7d;
    font-weight: 700;
}

.store-breadcrumb .is-current {
    color: #2f2520;
    font-weight: 800;
}

.storefront-overview {
    display: grid;
    grid-template-columns: 128px minmax(0, 1fr);
    gap: 18px;
    align-items: center;
}

.store-logo-tile {
    width: 128px;
    height: 128px;
    border-radius: 18px;
    border: 1px solid var(--menu-border);
    background: #fff;
    box-shadow: 0 12px 24px rgba(74, 32, 20, 0.09);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.store-logo-tile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    position: relative;
    z-index: 2;
}

.store-logo-initials {
    position: absolute;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    color: #7e3a2b;
    font-size: 2rem;
    font-weight: 800;
    letter-spacing: 0.03em;
    background: radial-gradient(circle at 30% 20%, #fff6ea 0%, #ffeddc 100%);
}

.storefront-copy h1 {
    margin: 0 0 6px;
    font-size: clamp(2rem, 3vw, 3rem);
    line-height: 1.04;
    letter-spacing: -0.03em;
    color: var(--menu-ink);
}

.storefront-categories {
    margin: 0 0 6px;
    color: #845a47;
    font-size: 0.96rem;
    font-weight: 600;
}

.storefront-subtitle {
    margin: 0 0 10px;
    color: var(--menu-muted);
    font-size: 0.95rem;
    line-height: 1.6;
}

.storefront-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 18px;
    margin-bottom: 6px;
}

.storefront-meta-row span,
.storefront-meta-row a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #4a352b;
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
}

.storefront-meta-row a:hover {
    color: var(--menu-red);
}

.storefront-meta-row-secondary a:first-child {
    color: #b85b1b;
}

@media (max-width: 860px) {
    .storefront-overview {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .store-logo-tile {
        width: 110px;
        height: 110px;
    }
}

@media (max-width: 640px) {
    .storefront-header {
        padding-top: 14px;
    }

    .storefront-copy h1 {
        font-size: 1.85rem;
    }

    .storefront-meta-row {
        gap: 10px 12px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
