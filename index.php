<?php
session_start();
require_once 'includes/config.php';

$current_page = 'home';
$page_title = 'Marketplace Home';
$show_welcome = !empty($_SESSION['register_success']);
$user_email = $_SESSION['register_email'] ?? '';
unset($_SESSION['register_success'], $_SESSION['register_email']);

function asset_path($path, $fallback = 'images/store-bg.jpg') {
    $path = trim((string)$path);
    if ($path !== '' && (stripos($path, 'http://') === 0 || stripos($path, 'https://') === 0)) return $path;
    $candidates = [];
    if ($path !== '') {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        $candidates[] = $path;
        if (strpos($path, '/') === false) {
            $candidates[] = 'uploads/products/' . $path;
            $candidates[] = 'images/menu/' . $path;
            $candidates[] = 'images/' . $path;
        }
    }
    $candidates[] = ltrim(str_replace('\\', '/', $fallback), '/');
    foreach ($candidates as $candidate) {
        if ($candidate !== '' && is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate))) return $candidate;
    }
    return $fallback;
}

function norm_key($value) {
    $value = strtolower(trim((string)$value));
    $value = preg_replace('/\b(branch|store|lechon|delights)\b/', ' ', $value);
    $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
    return trim(preg_replace('/\s+/', ' ', $value));
}

function add_unique_limited(array &$items, $value, $limit = 3) {
    $value = trim((string)$value);
    if ($value === '' || in_array($value, $items, true) || count($items) >= $limit) return;
    $items[] = $value;
}

function location_label($address, $city = '', $province = '') {
    $parts = [];
    $address = trim((string)$address);
    $city = trim((string)$city);
    $province = trim((string)$province);
    if ($address !== '') {
        $chunks = array_values(array_filter(array_map('trim', explode(',', $address))));
        if (!empty($chunks)) $parts[] = $chunks[0];
    }
    if ($city !== '') $parts[] = $city;
    if ($province !== '' && strcasecmp($province, $city) !== 0) $parts[] = $province;
    return !empty($parts) ? implode(', ', array_unique($parts)) : 'Metro Manila';
}

function business_type_label($type) {
    $type = trim((string)$type);
    return $type === '' ? 'Partner store' : ucwords(str_replace('_', ' ', $type));
}

function store_menu_link(array $store) {
    $params = [];
    $seller_id = isset($store['seller_id']) ? (int)$store['seller_id'] : 0;
    $branch_id = isset($store['branch_id']) ? (int)$store['branch_id'] : 0;

    if ($seller_id > 0) $params['seller_id'] = $seller_id;
    if ($branch_id > 0) $params['branch_id'] = $branch_id;

    return empty($params) ? 'menu.php' : 'menu.php?' . http_build_query($params);
}

$current_user_address = '';
if (!empty($_SESSION['user_id'])) {
    $stmt = mysqli_prepare($conn, "SELECT address FROM users WHERE id = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        $current_user_address = trim((string)($row['address'] ?? ''));
        if ($result) mysqli_free_result($result);
        mysqli_stmt_close($stmt);
    }
}

$sales_map = [];
$sales_sql = "SELECT p.id, COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.quantity ELSE 0 END),0) total_sold
              FROM products p
              LEFT JOIN order_items oi ON (oi.product_id = p.product_id OR oi.product_id = CAST(p.id AS CHAR))
              LEFT JOIN orders o ON oi.order_id = o.id AND o.is_archived = 0 AND o.status <> 'cancelled'
              WHERE p.is_archived = 0
              GROUP BY p.id";
$sales_result = mysqli_query($conn, $sales_sql);
if ($sales_result) {
    while ($row = mysqli_fetch_assoc($sales_result)) $sales_map[(int)$row['id']] = (int)$row['total_sold'];
    mysqli_free_result($sales_result);
}

$branches = [];
$branch_by_email = [];
$branch_by_name = [];
$branch_result = mysqli_query($conn, "SELECT store_id, store_name, address, city, province, phone, email, opening_hours, latitude, longitude FROM store_locations WHERE is_active = 1 ORDER BY store_name");
if ($branch_result) {
    while ($row = mysqli_fetch_assoc($branch_result)) {
        $branch = [
            'id' => (int)$row['store_id'],
            'name' => trim((string)$row['store_name']),
            'address' => trim((string)$row['address']),
            'city' => trim((string)$row['city']),
            'province' => trim((string)$row['province']),
            'phone' => trim((string)$row['phone']),
            'email' => strtolower(trim((string)$row['email'])),
            'hours' => trim((string)$row['opening_hours']),
            'latitude' => isset($row['latitude']) ? (float)$row['latitude'] : null,
            'longitude' => isset($row['longitude']) ? (float)$row['longitude'] : null
        ];
        $branches[] = $branch;
        if ($branch['email'] !== '') $branch_by_email[$branch['email']] = $branch;
        $branch_by_name[norm_key($branch['name'])] = $branch;
    }
    mysqli_free_result($branch_result);
}

$stores = [];
$seller_result = mysqli_query($conn, "SELECT id, full_name, email, phone, address, business_name, business_type, created_at FROM users WHERE account_type = 'organization' AND is_active = 1 ORDER BY COALESCE(NULLIF(TRIM(business_name), ''), full_name)");
if ($seller_result) {
    while ($row = mysqli_fetch_assoc($seller_result)) {
        $name = trim((string)$row['business_name']) !== '' ? trim((string)$row['business_name']) : trim((string)$row['full_name']) . ' Store';
        $email = strtolower(trim((string)$row['email']));
        $match = $branch_by_email[$email] ?? ($branch_by_name[norm_key($name)] ?? null);
        $stores['seller-' . (int)$row['id']] = [
            'key' => 'seller-' . (int)$row['id'],
            'name' => $name,
            'type' => 'partner',
            'seller_id' => (int)$row['id'],
            'branch_id' => $match ? (int)($match['id'] ?? 0) : 0,
            'business_type' => business_type_label($row['business_type']),
            'phone' => trim((string)$row['phone']),
            'location' => $match ? location_label($match['address'], $match['city'], $match['province']) : location_label($row['address'] ?? ''),
            'branch' => $match,
            'latitude' => $match['latitude'] ?? null,
            'longitude' => $match['longitude'] ?? null,
            'city' => $match['city'] ?? '',
            'province' => $match['province'] ?? '',
            'image' => '',
            'count' => 0,
            'start' => null,
            'rating_sum' => 0,
            'rating_count' => 0,
            'rating' => 0,
            'reviews' => 0,
            'tags' => [],
            'items' => [],
            'live' => false,
            'note' => 'Waiting for first menu upload',
            'joined' => date('M Y', strtotime((string)$row['created_at']))
        ];
    }
    mysqli_free_result($seller_result);
}

$products = [];
$categories = [];
$global_min = null;
$global_rating_sum = 0;
$global_rating_count = 0;
$global_reviews = 0;
$product_sql = "SELECT p.id, p.seller_id, p.name, p.category, p.price, p.image, p.avg_rating, p.review_count, COALESCE(NULLIF(TRIM(u.business_name), ''), 'Lechon Delights Kitchen') seller_name
                FROM products p LEFT JOIN users u ON p.seller_id = u.id
                WHERE p.is_archived = 0 AND p.is_active = 1
                ORDER BY p.created_at DESC, p.id DESC";
$product_result = mysqli_query($conn, $product_sql);
if ($product_result) {
    while ($row = mysqli_fetch_assoc($product_result)) {
        $seller_id = isset($row['seller_id']) ? (int)$row['seller_id'] : 0;
        $key = $seller_id > 0 ? 'seller-' . $seller_id : 'platform-main';
        if (!isset($stores[$key])) {
            $stores[$key] = [
                'key' => $key,
                'name' => trim((string)$row['seller_name']),
                'type' => $seller_id > 0 ? 'seller' : 'platform',
                'seller_id' => $seller_id > 0 ? $seller_id : 0,
                'branch_id' => 0,
                'business_type' => $seller_id > 0 ? 'Marketplace seller' : 'Flagship kitchen',
                'phone' => '',
                'location' => $seller_id > 0 ? 'Marketplace storefront' : 'Core catalog',
                'branch' => null,
                'latitude' => null,
                'longitude' => null,
                'city' => '',
                'province' => '',
                'image' => '',
                'count' => 0,
                'start' => null,
                'rating_sum' => 0,
                'rating_count' => 0,
                'rating' => 0,
                'reviews' => 0,
                'tags' => [],
                'items' => [],
                'live' => false,
                'note' => 'Menu available today',
                'joined' => 'Core'
            ];
        }
        $price = (float)$row['price'];
        $rating = (float)$row['avg_rating'];
        $category = trim((string)$row['category']) !== '' ? trim((string)$row['category']) : 'Filipino favorites';
        $image = asset_path($row['image'] ?? '', 'images/menu/whole-lechon.jpg');
        $stores[$key]['live'] = true;
        $stores[$key]['count']++;
        $stores[$key]['start'] = $stores[$key]['start'] === null ? $price : min($stores[$key]['start'], $price);
        $stores[$key]['reviews'] += (int)$row['review_count'];
        if ($rating > 0) { $stores[$key]['rating_sum'] += $rating; $stores[$key]['rating_count']++; $global_rating_sum += $rating; $global_rating_count++; }
        if ($stores[$key]['image'] === '') $stores[$key]['image'] = $image;
        add_unique_limited($stores[$key]['tags'], $category, 3);
        add_unique_limited($stores[$key]['items'], $row['name'], 3);
        $categories[$category] = ($categories[$category] ?? 0) + 1;
        $global_min = $global_min === null ? $price : min($global_min, $price);
        $global_reviews += (int)$row['review_count'];
        $products[] = ['name' => trim((string)$row['name']), 'store' => $stores[$key]['name'], 'category' => $category, 'price' => $price, 'rating' => $rating, 'reviews' => (int)$row['review_count'], 'sold' => (int)($sales_map[(int)$row['id']] ?? 0), 'image' => $image];
    }
    mysqli_free_result($product_result);
}

arsort($categories);
usort($products, static function ($a, $b) { return [$b['sold'], $b['reviews'], $b['rating']] <=> [$a['sold'], $a['reviews'], $a['rating']]; });
$featured_products = array_slice($products, 0, 8);
$global_rating = $global_rating_count > 0 ? $global_rating_sum / $global_rating_count : 0;
$branch_tags = array_slice(array_keys($categories), 0, 3);
$branch_items = array_slice(array_column($featured_products, 'name'), 0, 3);

foreach ($branches as $branch) {
    $exists = false;
    foreach ($stores as $store) { if (!empty($store['branch']) && (int)$store['branch']['id'] === (int)$branch['id']) { $exists = true; break; } }
    if ($exists) continue;
    $stores['branch-' . $branch['id']] = [
        'key' => 'branch-' . $branch['id'],
        'name' => $branch['name'],
        'type' => 'branch',
        'seller_id' => 0,
        'branch_id' => (int)$branch['id'],
        'business_type' => 'Pickup branch',
        'phone' => $branch['phone'],
        'location' => location_label($branch['address'], $branch['city'], $branch['province']),
        'branch' => $branch,
        'latitude' => $branch['latitude'] ?? null,
        'longitude' => $branch['longitude'] ?? null,
        'city' => $branch['city'],
        'province' => $branch['province'],
        'image' => asset_path('images/store-bg.jpg', 'images/hero-bg.jpg'),
        'count' => count($products),
        'start' => $global_min,
        'rating_sum' => 0,
        'rating_count' => 0,
        'rating' => $global_rating,
        'reviews' => $global_reviews,
        'tags' => !empty($branch_tags) ? $branch_tags : ['Lechon favorites'],
        'items' => !empty($branch_items) ? $branch_items : ['Whole Lechon', 'Lechon Belly'],
        'live' => !empty($products),
        'note' => $branch['hours'] !== '' ? 'Open today: ' . $branch['hours'] : 'Available for pickup',
        'joined' => 'Branch network'
    ];
}

foreach ($stores as &$store) {
    if (!isset($store['seller_id'])) $store['seller_id'] = 0;
    if (!isset($store['branch_id'])) {
        $store['branch_id'] = !empty($store['branch']) && !empty($store['branch']['id']) ? (int)$store['branch']['id'] : 0;
    }
    if ($store['rating_count'] > 0) $store['rating'] = $store['rating_sum'] / $store['rating_count'];
    if ($store['image'] === '') $store['image'] = asset_path('images/hero-bg.jpg', 'images/store-bg.jpg');
    if (empty($store['tags'])) $store['tags'] = [$store['business_type']];
    $store['summary'] = !empty($store['items']) ? implode(' | ', $store['items']) : 'Storefront profile is ready on the platform.';
    $store['search'] = strtolower(trim($store['name'] . ' ' . $store['location'] . ' ' . implode(' ', $store['tags']) . ' ' . implode(' ', $store['items'])));
    $store['is_partner'] = in_array($store['type'], ['partner', 'seller', 'platform'], true);
    $store['is_branch'] = $store['type'] === 'branch' || !empty($store['branch']);
    $store['is_cavite'] = stripos((string)$store['location'], 'cavite') !== false || stripos((string)$store['province'], 'cavite') !== false || stripos((string)$store['city'], 'cavite') !== false;
    $store['menu_link'] = store_menu_link($store);
}
unset($store);

$stores = array_values($stores);
usort($stores, static function ($a, $b) { return [$b['live'] ? 1 : 0, $b['count'], $b['type'] === 'platform' ? 1 : 0, $a['name']] <=> [$a['live'] ? 1 : 0, $a['count'], $a['type'] === 'platform' ? 1 : 0, $b['name']]; });

$spotlights = array_slice($stores, 0, min(3, count($stores)));
$visible_store_count = count($stores);
$registered_store_count = count(array_filter($stores, static fn($store) => $store['type'] === 'partner'));
$pickup_branch_count = count($branches);
$live_store_count = count(array_filter($stores, static fn($store) => !empty($store['live'])));
$city_count = count(array_unique(array_filter(array_map(static fn($branch) => $branch['city'], $branches))));
$cavite_branch_count = count(array_filter($branches, static fn($branch) => stripos((string)($branch['province'] ?? ''), 'cavite') !== false || stripos((string)($branch['city'] ?? ''), 'cavite') !== false));
$top_brand_stores = array_slice(array_values(array_filter($stores, static fn($store) => !empty($store['is_partner']))), 0, 6);
$top_shop_stores = array_slice(array_values(array_filter($stores, static fn($store) => !empty($store['is_branch']))), 0, 6);

include 'includes/header.php';
?>
<style>
.market-home {
    --menu-red: #b3261e;
    --menu-orange: #ef6b2e;
    --menu-cream: #fff8ef;
    --rose: #b3261e;
    --rose-soft: #ffe7d3;
    --rose-wash: #fff2e4;
    --ink: #2a211d;
    --muted: #7a6c63;
    --line: #efddcd;
    --card: #ffffff;
    --shadow-soft: 0 20px 42px rgba(74, 32, 20, 0.14);
    --shadow-card: 0 12px 26px rgba(74, 32, 20, 0.1);
    --motion-ease: cubic-bezier(.22, 1, .36, 1);
    --motion-fast: .22s;
    --motion-base: .28s;
    --transition-fast: all var(--motion-fast) var(--motion-ease);
    --transition-lift: transform var(--motion-fast) var(--motion-ease), box-shadow var(--motion-fast) var(--motion-ease), border-color var(--motion-fast) var(--motion-ease), background-color var(--motion-fast) var(--motion-ease), color var(--motion-fast) var(--motion-ease);
    position: relative;
    overflow: visible;
    background:
        radial-gradient(circle at 8% -5%, rgba(239, 107, 46, 0.14), transparent 36%),
        radial-gradient(circle at 90% 12%, rgba(179, 38, 30, 0.12), transparent 32%),
        linear-gradient(180deg, #fff8ef 0%, #fff9f2 34%, #ffffff 100%);
    color: var(--ink);
    padding: 20px 0 56px;
}

.market-home::before,
.market-home::after {
    content: "";
    position: absolute;
    border-radius: 999px;
    pointer-events: none;
    z-index: 0;
}

.market-home::before {
    width: 260px;
    height: 260px;
    right: -80px;
    top: 160px;
    background: radial-gradient(circle, rgba(239, 107, 46, 0.2), rgba(239, 107, 46, 0));
}

.market-home::after {
    width: 220px;
    height: 220px;
    left: -70px;
    top: 520px;
    background: radial-gradient(circle, rgba(179, 38, 30, 0.2), rgba(179, 38, 30, 0));
}

.market-home .container {
    max-width: 1240px;
    position: relative;
    z-index: 1;
}

.market-hero-grid,
.market-head,
.market-toolbar,
.market-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    flex-wrap: wrap;
}

.market-hero-grid {
    padding: 34px;
    border-radius: 36px;
    border: 1px solid var(--line);
    background:
        radial-gradient(circle at 82% 16%, rgba(239, 107, 46, 0.16), transparent 28%),
        radial-gradient(circle at 12% 76%, rgba(179, 38, 30, 0.1), transparent 24%),
        linear-gradient(180deg, #fffefc 0%, #fff7ec 100%);
    box-shadow: 0 22px 46px rgba(74, 32, 20, 0.13);
}

.market-btn,
.market-btn-soft,
.market-btn-ghost,
.market-card-btn,
.market-card-btn-soft,
.market-card-btn-disabled {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 48px;
    padding: 0 18px;
    border-radius: 999px;
    font-weight: 800;
    text-decoration: none;
    transition: var(--transition-lift);
}

.market-btn,
.market-card-btn {
    background: linear-gradient(135deg, var(--menu-red), var(--menu-orange));
    color: #fff;
    border: none;
    box-shadow: 0 12px 26px rgba(179, 38, 30, 0.28);
}

.market-btn-soft {
    background: #fff;
    border: 1px solid var(--line);
    color: var(--ink);
}

.market-btn-ghost,
.market-card-btn-soft {
    background: #fff;
    border: 1px solid var(--line);
    color: var(--ink);
}

.market-card-btn-disabled {
    background: #fff8f0;
    border: 1px dashed #e6cdb8;
    color: #9a7e6f;
}

.market-btn:hover,
.market-btn-soft:hover,
.market-btn-ghost:hover,
.market-card-btn:hover,
.market-card-btn-soft:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 30px rgba(74, 32, 20, 0.18);
}

.market-hero {
    padding: 24px 0 36px;
}

.market-copy {
    flex: 1 1 680px;
}

.market-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
    padding: 8px 12px;
    border-radius: 999px;
    background: #ffe8d2;
    color: var(--rose);
    font-size: 0.82rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.market-copy h1 {
    margin: 0 0 16px;
    max-width: 780px;
    font-family: "Outfit", "Plus Jakarta Sans", sans-serif;
    font-size: clamp(2.6rem, 4vw, 4.5rem);
    line-height: 1;
    letter-spacing: -0.05em;
}

.market-copy p,
.market-head p,
.market-card-copy,
.market-dish-meta,
.market-branch-meta {
    color: var(--muted);
    line-height: 1.75;
}

.market-copy p {
    max-width: 720px;
    font-size: 1.02rem;
}

.market-search {
    max-width: 760px;
    margin-top: 18px;
    padding: 18px;
    border: 1px solid var(--line);
    border-radius: 30px;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(10px);
    box-shadow: 0 18px 32px rgba(74, 32, 20, 0.12);
}

.market-address {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
    font-weight: 700;
}

.market-address span:last-child {
    color: var(--muted);
    font-weight: 600;
}

.market-search-row {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 12px;
}

.market-input {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 18px;
    background: #fff8f0;
    border: 1px solid transparent;
    border-radius: 18px;
}

.market-input:focus-within {
    border-color: #e2ba9c;
    background: #fff;
}

.market-input input {
    width: 100%;
    min-height: 56px;
    border: none;
    outline: none;
    background: transparent;
    color: var(--ink);
}

.market-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-top: 24px;
}

.market-stat,
.market-toolbar-note {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 22px;
    box-shadow: var(--shadow-card);
}

.market-stat {
    padding: 20px;
}

.market-stat strong {
    display: block;
    margin-bottom: 5px;
    font-size: 1.45rem;
    font-family: "Outfit", "Plus Jakarta Sans", sans-serif;
}

.market-side {
    flex: 0 1 390px;
    padding: 18px;
    border: 1px solid var(--line);
    border-radius: 30px;
    background: rgba(255, 255, 255, 0.92);
    box-shadow: 0 18px 40px rgba(74, 32, 20, 0.14);
}

.market-panel {
    margin-bottom: 16px;
    padding: 24px;
    border: 1px solid #f0dbc7;
    border-radius: 28px;
    background:
        radial-gradient(circle at top right, rgba(239, 107, 46, 0.14), transparent 36%),
        linear-gradient(180deg, #fffefc 0%, #fff4e9 100%);
}

.market-panel span {
    display: inline-flex;
    margin-bottom: 12px;
    padding: 8px 14px;
    border-radius: 999px;
    background: #ffe8d2;
    color: var(--rose);
    font-size: 0.78rem;
    font-weight: 800;
}

.market-panel h2 {
    margin: 0 0 8px;
    font-size: 1.75rem;
    line-height: 1.08;
}

.market-panel p {
    margin: 0;
    color: var(--muted);
}

.market-spotlight {
    display: grid;
    gap: 12px;
}

.market-spot-card,
.market-mini-card,
.market-status-card,
.market-dish,
.market-branch,
.market-sidebar,
.market-store-row {
    background: var(--card);
    border: 1px solid var(--line);
    box-shadow: 0 14px 30px rgba(74, 32, 20, 0.11);
}

.market-spot-card {
    display: grid;
    grid-template-columns: 78px 1fr;
    gap: 12px;
    padding: 12px;
    border-radius: 20px;
}

.market-spot-thumb {
    width: 78px;
    height: 78px;
    border-radius: 16px;
    background-size: cover;
    background-position: center;
}

.market-spot-card h3,
.market-dish h3,
.market-branch h3,
.market-store-row-head h3 {
    margin: 0 0 6px;
    color: var(--ink);
}

.market-spot-card p {
    margin: 0 0 8px;
    color: var(--muted);
    font-size: 0.88rem;
    line-height: 1.55;
}

.market-spot-meta,
.market-card-sub,
.market-dish-meta,
.market-branch-meta,
.market-mini-meta,
.market-store-row-meta {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    font-size: 0.84rem;
}

.market-section {
    padding: 26px 0;
}

.market-head {
    margin-bottom: 18px;
    align-items: flex-end;
}

.market-head h2,
.market-mini-section h2 {
    margin: 0 0 8px;
    font-family: "Outfit", "Plus Jakarta Sans", sans-serif;
    font-size: clamp(1.9rem, 2.3vw, 2.8rem);
    letter-spacing: -0.04em;
}

.market-toolbar {
    margin-bottom: 18px;
}

.market-toolbar-note {
    padding: 12px 16px;
    color: var(--muted);
    font-size: 0.9rem;
    font-weight: 700;
}

.market-banner {
    margin-top: 8px;
    padding: 28px;
    border: 1px solid #efddcd;
    border-radius: 32px;
    background:
        radial-gradient(circle at top right, rgba(239, 107, 46, 0.14), transparent 28%),
        linear-gradient(180deg, #fffaf3 0%, #fff1e2 100%);
    box-shadow: var(--shadow-soft);
}

.market-banner h2 {
    margin: 0 0 8px;
    font-size: clamp(1.7rem, 2vw, 2.4rem);
    line-height: 1.08;
}

.market-banner p {
    margin: 0;
    max-width: 760px;
    color: var(--muted);
}

.market-explorer {
    display: grid;
    grid-template-columns: 280px minmax(0, 1fr);
    gap: 28px;
    align-items: start;
}

.market-sidebar {
    position: sticky;
    top: 92px;
    align-self: start;
    padding: 24px;
    border-radius: 26px;
}

.market-sidebar h3,
.market-sidebar h4 {
    margin: 0 0 14px;
    color: var(--ink);
}

.market-sidebar h3 {
    font-size: 1.25rem;
}

.market-sidebar h4 {
    font-size: 1rem;
}

.market-sidebar-section + .market-sidebar-section {
    margin-top: 24px;
    padding-top: 24px;
    border-top: 1px solid var(--line);
}

.market-radio-list,
.market-check-list {
    display: grid;
    gap: 14px;
}

.market-radio,
.market-check {
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 600;
    color: var(--ink);
    cursor: pointer;
}

.market-radio input,
.market-check input {
    width: 20px;
    height: 20px;
    accent-color: var(--rose);
}

.market-helper {
    font-size: 0.88rem;
    color: var(--muted);
    line-height: 1.65;
}

.market-detect-btn {
    width: 100%;
    justify-content: center;
}

.market-status-card {
    margin-bottom: 20px;
    padding: 18px;
    border-radius: 24px;
}

.market-status-card strong {
    display: block;
    margin-bottom: 6px;
}

.market-status-card p {
    margin: 0;
    color: var(--muted);
}

.market-mini-section + .market-mini-section {
    margin-top: 24px;
}

.market-mini-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 18px;
}

.market-mini-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    grid-template-areas:
        "body body"
        "thumb arrow";
    column-gap: 14px;
    row-gap: 14px;
    align-items: end;
    padding: 18px;
    border-radius: 24px;
    color: inherit;
    text-decoration: none;
    transition: var(--transition-lift);
}

.market-mini-card:hover,
.market-store-row:hover,
.market-dish:hover,
.market-branch:hover {
    transform: translateY(-4px);
    box-shadow: 0 22px 40px rgba(74, 32, 20, 0.18);
}

.market-mini-thumb {
    grid-area: thumb;
    width: 96px;
    height: 96px;
    flex: 0 0 96px;
    border-radius: 20px;
    background-color: #fff4e8;
    background-position: center;
    background-size: cover;
}

.market-mini-body {
    grid-area: body;
    display: grid;
    gap: 6px;
    min-width: 0;
}

.market-mini-title {
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--ink);
    line-height: 1.15;
}

.market-mini-sub,
.market-mini-meta {
    font-size: 0.92rem;
    color: var(--muted);
    line-height: 1.45;
}

.market-mini-sub {
    overflow-wrap: anywhere;
}

.market-mini-meta {
    display: grid;
    gap: 4px;
}

.market-mini-meta span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.market-mini-arrow {
    grid-area: arrow;
    justify-self: end;
    align-self: center;
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--line);
    border-radius: 50%;
    background: #fff9f2;
    transition: var(--transition-lift);
}

.market-mini-card:hover .market-mini-arrow {
    transform: translateX(2px);
    background: #fff;
}

.market-store-list {
    display: grid;
    gap: 16px;
}

.market-store-row {
    display: grid;
    grid-template-columns: 92px minmax(0, 1fr) auto;
    gap: 16px;
    align-items: center;
    padding: 16px 18px;
    border-radius: 26px;
    transition: var(--transition-lift);
}

.market-store-row.is-hidden {
    display: none;
}

.market-store-row-thumb {
    width: 92px;
    height: 92px;
    border-radius: 20px;
    background-color: #fff4e8;
    background-position: center;
    background-size: cover;
}

.market-store-row-main {
    display: grid;
    gap: 8px;
    min-width: 0;
}

.market-store-row-head {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.market-type-pill,
.market-time-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 999px;
    font-size: 0.79rem;
    font-weight: 800;
}

.market-type-pill {
    background: #ffe8d2;
    color: #932d1f;
}

.market-time-pill {
    background: #fff3e5;
    color: #6b3a2a;
}

.market-store-row-copy {
    color: var(--muted);
    font-size: 0.92rem;
    line-height: 1.6;
}

.market-store-row-meta {
    color: #6b7387;
}

.market-store-row-side {
    display: grid;
    gap: 12px;
    justify-items: end;
}

.market-score-block {
    display: grid;
    gap: 8px;
    justify-items: end;
}

.market-score-block strong {
    font-size: 1.05rem;
}

.market-score-block span {
    font-size: 0.84rem;
    color: #8b7568;
}

.market-list-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.market-dishes,
.market-branches {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
}

.market-dish,
.market-branch {
    border-radius: 28px;
    overflow: hidden;
    transition: var(--transition-lift);
    background: #fffdfb;
}

.market-dish img {
    display: block;
    width: 100%;
    height: 170px;
    object-fit: cover;
}

.market-dish-body,
.market-branch-body {
    padding: 18px;
    background: linear-gradient(180deg, #fffefc 0%, #fff8f0 100%);
}

.market-dish-price {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
    font-weight: 800;
}

@keyframes marketFadeUp {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.market-hero .market-copy,
.market-hero .market-side {
    animation: marketFadeUp 0.5s ease both;
}

.market-mini-section,
.market-store-list .market-store-row,
.market-dishes .market-dish,
.market-branches .market-branch {
    animation: marketFadeUp 0.45s ease both;
}

.market-store-list .market-store-row:nth-child(2n) { animation-delay: 0.04s; }
.market-store-list .market-store-row:nth-child(3n) { animation-delay: 0.08s; }
.market-dishes .market-dish:nth-child(2n),
.market-branches .market-branch:nth-child(2n) { animation-delay: 0.06s; }

@media (prefers-reduced-motion: reduce) {
    .market-hero .market-copy,
    .market-hero .market-side,
    .market-mini-section,
    .market-store-list .market-store-row,
    .market-dishes .market-dish,
    .market-branches .market-branch {
        animation: none;
    }
}

@media (max-width: 1100px) {
    .market-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 980px) {
    .market-explorer {
        grid-template-columns: 1fr;
    }

    .market-sidebar {
        position: static;
    }

    .market-store-row {
        grid-template-columns: 76px minmax(0, 1fr);
    }

    .market-store-row-side {
        grid-column: 1 / -1;
        justify-items: start;
    }

    .market-list-actions {
        justify-content: flex-start;
    }
}

@media (max-width: 860px) {
    .market-hero-grid,
    .market-head,
    .market-toolbar,
    .market-banner {
        display: grid;
    }

    .market-search-row {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 640px) {
    .market-home {
        padding-top: 12px;
    }

    .market-copy h1 {
        font-size: 2.25rem;
    }

    .market-stats {
        grid-template-columns: 1fr;
    }

    .market-side,
    .market-search,
    .market-dish,
    .market-branch,
    .market-store-row {
        border-radius: 24px;
    }
}
</style>

<div class="market-home">
    <section class="market-hero">
        <div class="container">
            <div class="market-hero-grid">
                <div class="market-copy">
                    <span class="market-kicker">Modern lechon marketplace</span>
                    <h1>The easiest way to discover lechon shops, branches, and celebration favorites.</h1>
                    <p>Help customers find trusted lechon stores faster, compare nearby branches in one place, and give future partners a cleaner storefront that feels premium from the first visit.</p>
                    <div class="market-search">
                        <div class="market-address">
                            <i class="fas fa-location-dot"></i>
                            <span><?php echo $current_user_address !== '' ? htmlspecialchars(location_label($current_user_address)) : 'No saved address yet'; ?></span>
                            <span><?php echo $current_user_address !== '' ? 'Using your account location' : 'Search by store, city, or category'; ?></span>
                        </div>
                        <div class="market-search-row">
                            <label class="market-input" for="heroStoreSearch">
                                <i class="fas fa-magnifying-glass"></i>
                                <input type="text" id="heroStoreSearch" placeholder="Search stores, dishes, cities, or categories">
                            </label>
                            <a href="#marketplaceStores" class="market-btn"><i class="fas fa-compass"></i> Explore Stores</a>
                        </div>
                    </div>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:22px;">
                        <a href="menu.php" class="market-btn"><i class="fas fa-utensils"></i> Browse Full Menu</a>
                        <a href="locations.php" class="market-btn-ghost"><i class="fas fa-map-location-dot"></i> Pickup Branches</a>
                    </div>
                    <div class="market-stats">
                        <div class="market-stat"><strong><?php echo number_format($visible_store_count); ?></strong><span>Homepage storefronts</span></div>
                        <div class="market-stat"><strong><?php echo number_format($registered_store_count); ?></strong><span>Registered partner stores</span></div>
                        <div class="market-stat"><strong><?php echo number_format($pickup_branch_count); ?></strong><span>Pickup branches</span></div>
                        <div class="market-stat"><strong><?php echo number_format(count($products)); ?></strong><span>Live menu items</span></div>
                    </div>
                </div>
                <aside class="market-side">
                    <div class="market-panel">
                        <span>For customers and partners</span>
                        <h2>A calmer, cleaner storefront that helps people order faster.</h2>
                        <p>Search comes first, store cards are easier to scan, and every section supports discovery, trust, and stronger visibility for growing partner shops.</p>
                    </div>
                    <div class="market-spotlight">
                        <?php foreach ($spotlights as $spot): ?>
                            <article class="market-spot-card">
                                <div class="market-spot-thumb" style="background-image:url('<?php echo htmlspecialchars($spot['image']); ?>');"></div>
                                <div>
                                    <h3><?php echo htmlspecialchars($spot['name']); ?></h3>
                                    <p><?php echo htmlspecialchars($spot['summary']); ?></p>
                                    <div class="market-spot-meta">
                                        <span><i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($spot['business_type']); ?></span>
                                        <span><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($spot['location']); ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </aside>
            </div>
        </div>
    </section>
    <section class="market-section" id="marketplaceStores">
        <div class="container">
            <div class="market-head">
                <div>
                    <h2>Discover stores near you</h2>
                    <p>Find active partner shops, compare branches, and narrow the best lechon options with cleaner filters, smarter search, and nearby-store detection.</p>
                </div>
            </div>
            <div class="market-explorer">
                <aside class="market-sidebar">
                    <div class="market-sidebar-section">
                        <h3>Filters</h3>
                        <p class="market-helper">Sort by ratings, distance, and readiness to highlight the best matches for each customer visit.</p>
                    </div>
                    <div class="market-sidebar-section">
                        <h4>Sort by</h4>
                        <div class="market-radio-list">
                            <label class="market-radio"><input type="radio" name="storeSort" value="relevance" checked> <span>Relevance</span></label>
                            <label class="market-radio"><input type="radio" name="storeSort" value="fastest"> <span>Fastest delivery</span></label>
                            <label class="market-radio"><input type="radio" name="storeSort" value="distance"> <span>Distance</span></label>
                            <label class="market-radio"><input type="radio" name="storeSort" value="top_rated"> <span>Top rated</span></label>
                        </div>
                    </div>
                    <div class="market-sidebar-section">
                        <h4>Quick filters</h4>
                        <div class="market-check-list">
                            <label class="market-check"><input type="checkbox" id="filterRatings4"> <span>Ratings 4+</span></label>
                            <label class="market-check"><input type="checkbox" id="filterLiveOnly"> <span>Live menu only</span></label>
                            <label class="market-check"><input type="checkbox" id="filterPartnerOnly"> <span>Partner stores</span></label>
                            <label class="market-check"><input type="checkbox" id="filterBranchOnly"> <span>Pickup branches</span></label>
                            <label class="market-check"><input type="checkbox" id="filterNearbyOnly"> <span>Nearby only</span></label>
                        </div>
                    </div>
                    <div class="market-sidebar-section">
                        <h4>Nearest lechon shops</h4>
                        <p class="market-helper">Allow location access and the page will rank the closest saved branches first using your browser position and store coordinates.</p>
                        <button type="button" class="market-btn market-detect-btn" id="detectNearestStores"><i class="fas fa-location-crosshairs"></i> Detect nearest shops</button>
                        <p class="market-helper" id="nearestDetectStatus" style="margin-top:12px;">Waiting for location permission.</p>
                    </div>
                </aside>

                <div>
                    <div class="market-status-card">
                        <strong>Location-based discovery is ready</strong>
                        <p id="marketDistanceSummary">Click "Detect nearest shops" to estimate distance and travel time so customers can spot the most convenient stores first.</p>
                        <?php if ($cavite_branch_count === 0): ?>
                            <p style="margin-top:10px;color:#667085;">No branch is currently saved inside Cavite yet, so the page will surface the closest available branch until a Cavite location is added.</p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($top_brand_stores)): ?>
                    <section class="market-mini-section">
                        <h2>Top brands</h2>
                        <div class="market-mini-grid">
                            <?php foreach ($top_brand_stores as $store): ?>
                                <a href="<?php echo htmlspecialchars($store['menu_link']); ?>" class="market-mini-card">
                                    <div class="market-mini-thumb" style="background-image:url('<?php echo htmlspecialchars($store['image']); ?>');"></div>
                                    <div class="market-mini-body">
                                        <div class="market-mini-title"><?php echo htmlspecialchars($store['name']); ?></div>
                                        <div class="market-mini-sub"><?php echo htmlspecialchars($store['business_type']); ?></div>
                                        <div class="market-mini-meta">
                                            <span><i class="fas fa-star"></i> <?php echo $store['rating'] > 0 ? number_format((float)$store['rating'], 1) : 'New'; ?></span>
                                            <span data-role="mini-time"><?php echo !empty($store['live']) ? 'Ready today' : 'Coming soon'; ?></span>
                                        </div>
                                    </div>
                                    <span class="market-mini-arrow"><i class="fas fa-arrow-right"></i></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <?php if (!empty($top_shop_stores)): ?>
                    <section class="market-mini-section">
                        <h2>Top shops</h2>
                        <div class="market-mini-grid">
                            <?php foreach ($top_shop_stores as $store): ?>
                                <a href="<?php echo htmlspecialchars($store['menu_link']); ?>" class="market-mini-card">
                                    <div class="market-mini-thumb" style="background-image:url('<?php echo htmlspecialchars($store['image']); ?>');"></div>
                                    <div class="market-mini-body">
                                        <div class="market-mini-title"><?php echo htmlspecialchars($store['name']); ?></div>
                                        <div class="market-mini-sub"><?php echo htmlspecialchars($store['location']); ?></div>
                                        <div class="market-mini-meta">
                                            <span><i class="fas fa-map-location-dot"></i> Branch ready</span>
                                            <span data-role="mini-time"><?php echo htmlspecialchars($store['note']); ?></span>
                                        </div>
                                    </div>
                                    <span class="market-mini-arrow"><i class="fas fa-arrow-right"></i></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <section class="market-mini-section">
                        <h2>All stores</h2>
                        <div class="market-toolbar" style="margin-bottom:16px;">
                            <label class="market-input" for="gridStoreSearch">
                                <i class="fas fa-magnifying-glass"></i>
                                <input type="text" id="gridStoreSearch" placeholder="Search stores, dishes, tags, or cities">
                            </label>
                            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                                <div class="market-toolbar-note"><strong id="visibleStoreCount"><?php echo number_format($visible_store_count); ?></strong> stores visible</div>
                                <div class="market-toolbar-note"><?php echo number_format($live_store_count); ?> live storefronts</div>
                                <div class="market-toolbar-note"><?php echo number_format($city_count); ?> active cities</div>
                            </div>
                        </div>

                        <div class="market-store-list" id="marketStoreGrid">
                            <?php foreach ($stores as $index => $store): ?>
                                <?php
                                $price = $store['start'] !== null ? 'PHP ' . number_format((float)$store['start'], 2) : 'Coming soon';
                                $type_label = $store['type'] === 'branch' ? 'Pickup branch' : ($store['type'] === 'partner' ? 'Partner store' : ($store['type'] === 'platform' ? 'Marketplace favorite' : 'Seller'));
                                ?>
                                <article
                                    class="market-store-row"
                                    data-index="<?php echo (int)$index; ?>"
                                    data-search="<?php echo htmlspecialchars($store['search']); ?>"
                                    data-tags="<?php echo htmlspecialchars(strtolower(implode(' ', $store['tags']))); ?>"
                                    data-type="<?php echo htmlspecialchars($store['type']); ?>"
                                    data-live="<?php echo !empty($store['live']) ? '1' : '0'; ?>"
                                    data-rating="<?php echo number_format((float)$store['rating'], 2, '.', ''); ?>"
                                    data-reviews="<?php echo (int)$store['reviews']; ?>"
                                    data-count="<?php echo (int)$store['count']; ?>"
                                    data-lat="<?php echo $store['latitude'] !== null ? htmlspecialchars((string)$store['latitude']) : ''; ?>"
                                    data-lng="<?php echo $store['longitude'] !== null ? htmlspecialchars((string)$store['longitude']) : ''; ?>">
                                    <div class="market-store-row-thumb" style="background-image:url('<?php echo htmlspecialchars($store['image']); ?>');"></div>
                                    <div class="market-store-row-main">
                                        <div class="market-store-row-head">
                                            <h3><?php echo htmlspecialchars($store['name']); ?></h3>
                                            <span class="market-type-pill"><?php echo htmlspecialchars($type_label); ?></span>
                                            <span class="market-time-pill" data-role="time-label"><?php echo !empty($store['live']) ? 'Ready today' : 'Storefront incoming'; ?></span>
                                        </div>
                                        <div class="market-store-row-copy"><?php echo htmlspecialchars($store['summary']); ?></div>
                                        <div class="market-store-row-meta">
                                            <span><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($store['location']); ?></span>
                                            <span><i class="fas fa-star"></i> <?php echo $store['rating'] > 0 ? number_format((float)$store['rating'], 1) : 'New'; ?></span>
                                            <span><i class="fas fa-layer-group"></i> <?php echo htmlspecialchars(implode(', ', $store['tags'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="market-store-row-side">
                                        <div class="market-score-block">
                                            <strong><?php echo htmlspecialchars($price); ?></strong>
                                            <span>Starts at | <?php echo number_format((int)$store['count']); ?> dishes</span>
                                        </div>
                                        <div class="market-list-actions">
                                            <?php if (!empty($store['live'])): ?>
                                                <a href="<?php echo htmlspecialchars($store['menu_link']); ?>" class="market-card-btn"><i class="fas fa-utensils"></i> Browse</a>
                                            <?php else: ?>
                                                <span class="market-card-btn-disabled"><i class="fas fa-clock"></i> Soon</span>
                                            <?php endif; ?>
                                            <?php if ($store['type'] === 'branch' || !empty($store['branch'])): ?>
                                                <a href="locations.php" class="market-card-btn-soft"><i class="fas fa-map-location-dot"></i> Branch</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </section>

    <?php if (!empty($featured_products)): ?>
    <section class="market-section">
        <div class="container">
            <div class="market-head">
                <div>
                    <h2>Popular picks right now</h2>
                    <p>These featured dishes are pulled from your live catalog and surfaced using product activity, reviews, and ratings.</p>
                </div>
            </div>
            <div class="market-dishes">
                <?php foreach ($featured_products as $product): ?>
                    <article class="market-dish">
                        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                        <div class="market-dish-body">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="market-dish-meta">
                                <span><i class="fas fa-store"></i> <?php echo htmlspecialchars($product['store']); ?></span>
                                <span><i class="fas fa-tags"></i> <?php echo htmlspecialchars($product['category']); ?></span>
                                <?php if ($product['rating'] > 0): ?><span><i class="fas fa-star"></i> <?php echo number_format((float)$product['rating'], 1); ?></span><?php endif; ?>
                            </div>
                            <div class="market-dish-price">
                                <span>PHP <?php echo number_format((float)$product['price'], 2); ?></span>
                                <span><?php echo number_format((int)$product['sold']); ?> sold</span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($branches)): ?>
    <section class="market-section">
        <div class="container">
            <div class="market-head">
                <div>
                    <h2>Pickup branches</h2>
                    <p>Keep your physical store network visible for customers who want branch pickup, quick directions, or store hours at a glance.</p>
                </div>
            </div>
            <div class="market-branches">
                <?php foreach ($branches as $branch): ?>
                    <article class="market-branch">
                        <div class="market-branch-body">
                            <h3><?php echo htmlspecialchars($branch['name']); ?></h3>
                            <div class="market-branch-meta">
                                <span><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars(location_label($branch['address'], $branch['city'], $branch['province'])); ?></span>
                                <span><i class="fas fa-clock"></i> <?php echo htmlspecialchars($branch['hours'] !== '' ? $branch['hours'] : 'See branch hours'); ?></span>
                            </div>
                            <p style="margin:0 0 14px;color:#667085;line-height:1.7;"><?php echo htmlspecialchars($branch['phone'] !== '' ? 'Contact: ' . $branch['phone'] : 'This branch is active in your location directory.'); ?></p>
                            <a href="locations.php" class="market-card-btn-soft"><i class="fas fa-map-location-dot"></i> Open Locations</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="market-section">
        <div class="container">
            <div class="market-banner">
                <div>
                    <h2>Grow the marketplace with more partner stores</h2>
                    <p>Approved franchisees and organization accounts can appear here as richer storefronts, complete with live menu counts, starter pricing, searchable tags, and branch visibility.</p>
                </div>
                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="franchise_application.php" class="market-btn-soft"><i class="fas fa-file-signature"></i> Apply for Franchise</a>
                    <a href="seller_products.php" class="market-btn-soft"><i class="fas fa-box-open"></i> Manage Store Products</a>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const heroSearch = document.getElementById('heroStoreSearch');
    const gridSearch = document.getElementById('gridStoreSearch');
    const headerSearch = document.getElementById('marketHeaderSearch');
    const storeGrid = document.getElementById('marketStoreGrid');
    const rows = Array.from(document.querySelectorAll('.market-store-row'));
    const visibleCount = document.getElementById('visibleStoreCount');
    const distanceSummary = document.getElementById('marketDistanceSummary');
    const detectNearestButton = document.getElementById('detectNearestStores');
    const detectNearestStatus = document.getElementById('nearestDetectStatus');
    const sortInputs = Array.from(document.querySelectorAll('input[name="storeSort"]'));
    const filterRatings4 = document.getElementById('filterRatings4');
    const filterLiveOnly = document.getElementById('filterLiveOnly');
    const filterPartnerOnly = document.getElementById('filterPartnerOnly');
    const filterBranchOnly = document.getElementById('filterBranchOnly');
    const filterNearbyOnly = document.getElementById('filterNearbyOnly');
    let currentSort = 'relevance';
    let locationReady = false;

    function normalizeSearch(value) {
        return (value || '').toString().toLowerCase().trim().replace(/\s+/g, ' ');
    }

    function syncInputs(source, value) {
        if (heroSearch && source !== heroSearch) heroSearch.value = value;
        if (gridSearch && source !== gridSearch) gridSearch.value = value;
        if (headerSearch && source !== headerSearch) headerSearch.value = value;
    }

    function toRadians(value) {
        return value * (Math.PI / 180);
    }

    function haversineKm(lat1, lng1, lat2, lng2) {
        const earthRadiusKm = 6371;
        const dLat = toRadians(lat2 - lat1);
        const dLng = toRadians(lng2 - lng1);
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return earthRadiusKm * c;
    }

    function getSortValue(row, key) {
        if (key === 'distance' || key === 'fastest') {
            const distance = parseFloat(row.dataset.distance || '');
            return Number.isFinite(distance) ? distance : Number.POSITIVE_INFINITY;
        }
        if (key === 'top_rated') {
            return -((parseFloat(row.dataset.rating || '0') * 100) + parseInt(row.dataset.reviews || '0', 10));
        }
        return parseInt(row.dataset.index || '0', 10);
    }

    function sortRows() {
        if (!storeGrid) return;
        if ((currentSort === 'distance' || currentSort === 'fastest') && !locationReady) {
            if (detectNearestStatus) detectNearestStatus.textContent = 'Enable location first to sort by distance or fastest delivery.';
        }
        const sorted = [...rows].sort(function (left, right) {
            if (currentSort === 'top_rated') {
                return getSortValue(left, 'top_rated') - getSortValue(right, 'top_rated');
            }
            if (currentSort === 'fastest') {
                const leftMinutes = parseFloat(left.dataset.minutes || '');
                const rightMinutes = parseFloat(right.dataset.minutes || '');
                const leftValue = Number.isFinite(leftMinutes) ? leftMinutes : getSortValue(left, 'distance');
                const rightValue = Number.isFinite(rightMinutes) ? rightMinutes : getSortValue(right, 'distance');
                return leftValue - rightValue;
            }
            if (currentSort === 'distance') {
                return getSortValue(left, 'distance') - getSortValue(right, 'distance');
            }
            return getSortValue(left, 'relevance') - getSortValue(right, 'relevance');
        });
        sorted.forEach(function (row) { storeGrid.appendChild(row); });
    }

    function applyFilters(source) {
        const rawQuery = ((source && source.value) || (headerSearch && headerSearch.value) || (heroSearch && heroSearch.value) || '').trim();
        const query = normalizeSearch(rawQuery);
        let shown = 0;
        syncInputs(source, rawQuery);
        rows.forEach(function (row) {
            const search = normalizeSearch(row.dataset.search || '');
            const rating = parseFloat(row.dataset.rating || '0');
            const isLive = row.dataset.live === '1';
            const isBranch = row.dataset.type === 'branch';
            const isPartner = row.dataset.type !== 'branch';
            const distance = parseFloat(row.dataset.distance || '');
            const matchQuery = query === '' || search.indexOf(query) !== -1;
            const matchRatings = !filterRatings4 || !filterRatings4.checked || rating >= 4;
            const matchLive = !filterLiveOnly || !filterLiveOnly.checked || isLive;
            const matchPartner = !filterPartnerOnly || !filterPartnerOnly.checked || isPartner;
            const matchBranch = !filterBranchOnly || !filterBranchOnly.checked || isBranch;
            const matchNearby = !filterNearbyOnly || !filterNearbyOnly.checked || !locationReady || (Number.isFinite(distance) && distance <= 35);
            const visible = matchQuery && matchRatings && matchLive && matchPartner && matchBranch && matchNearby;
            row.classList.toggle('is-hidden', !visible);
            if (visible) shown += 1;
        });
        if (visibleCount) visibleCount.textContent = shown.toString();
    }

    function updateNearest(lat, lng) {
        let nearestName = '';
        let nearestDistance = Number.POSITIVE_INFINITY;

        rows.forEach(function (row) {
            const storeLat = parseFloat(row.dataset.lat || '');
            const storeLng = parseFloat(row.dataset.lng || '');
            const timeLabel = row.querySelector('[data-role="time-label"]');

            if (!Number.isFinite(storeLat) || !Number.isFinite(storeLng)) {
                row.dataset.distance = '';
                row.dataset.minutes = '';
                if (timeLabel) timeLabel.textContent = row.dataset.live === '1' ? 'Ready today' : 'Storefront incoming';
                return;
            }

            const distanceKm = haversineKm(lat, lng, storeLat, storeLng);
            const minutes = Math.max(5, Math.round((distanceKm * 4.2) + 6));
            row.dataset.distance = distanceKm.toFixed(2);
            row.dataset.minutes = minutes.toString();

            if (timeLabel) {
                timeLabel.textContent = distanceKm.toFixed(1) + ' km | ' + minutes + ' min';
            }

            if (distanceKm < nearestDistance) {
                nearestDistance = distanceKm;
                nearestName = row.querySelector('h3') ? row.querySelector('h3').textContent.trim() : '';
            }
        });

        locationReady = true;
        if (detectNearestStatus) detectNearestStatus.textContent = 'Location detected. Stores can now be sorted by fastest delivery or distance.';
        if (distanceSummary) {
            distanceSummary.textContent = nearestName !== ''
                ? 'Nearest detected shop: ' + nearestName + ' at about ' + nearestDistance.toFixed(1) + ' km from your current location.'
                : 'Location detected, but no stores with saved coordinates were found.';
        }

        currentSort = 'distance';
        sortInputs.forEach(function (input) {
            input.checked = input.value === 'distance';
        });
        sortRows();
        applyFilters(heroSearch || gridSearch);
    }

    if (heroSearch) heroSearch.addEventListener('input', function () { applyFilters(heroSearch); });
    if (gridSearch) gridSearch.addEventListener('input', function () { applyFilters(gridSearch); });
    if (headerSearch) headerSearch.addEventListener('input', function () { applyFilters(headerSearch); });
    sortInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            currentSort = input.value;
            sortRows();
            applyFilters(heroSearch || gridSearch);
        });
    });
    [filterRatings4, filterLiveOnly, filterPartnerOnly, filterBranchOnly, filterNearbyOnly].forEach(function (control) {
        if (!control) return;
        control.addEventListener('change', function () {
            if (control === filterNearbyOnly && filterNearbyOnly.checked && !locationReady) {
                if (detectNearestStatus) detectNearestStatus.textContent = 'Nearby filter will start working after you allow location access.';
                if (distanceSummary) distanceSummary.textContent = 'Use "Detect nearest shops" to filter the store list by real distance.';
            }
            applyFilters(heroSearch || gridSearch);
        });
    });
    if (detectNearestButton) {
        detectNearestButton.addEventListener('click', function () {
            if (!navigator.geolocation) {
                if (detectNearestStatus) detectNearestStatus.textContent = 'This browser does not support geolocation.';
                if (distanceSummary) distanceSummary.textContent = 'Geolocation is unavailable, so nearest-shop detection could not run.';
                return;
            }

            if (detectNearestStatus) detectNearestStatus.textContent = 'Detecting your current location...';
            navigator.geolocation.getCurrentPosition(
                function (position) {
                    updateNearest(position.coords.latitude, position.coords.longitude);
                },
                function () {
                    if (detectNearestStatus) detectNearestStatus.textContent = 'Location permission was denied. You can still browse and sort by rating.';
                    if (distanceSummary) distanceSummary.textContent = 'Nearest Cavite-style sorting needs browser location access. Please allow location if you want true nearest results.';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
            );
        });
    }

    const initialSearch = new URLSearchParams(window.location.search).get('search');
    if (initialSearch) {
        syncInputs(null, initialSearch);
    }

    sortRows();
    applyFilters(heroSearch || gridSearch || headerSearch);

    <?php if ($show_welcome): ?>
    Swal.fire({
        icon: 'success',
        title: 'Welcome!',
        html: '<p style="font-size:1.05rem;margin-bottom:10px;color:#2b2f3a;">Registration successful.</p><p style="font-size:.95rem;color:#667085;">You are now signed in as <strong><?php echo htmlspecialchars($user_email, ENT_QUOTES); ?></strong>.</p><p style="font-size:.9rem;color:#7a8395;margin-top:14px;">Explore the marketplace and start browsing stores.</p>',
        confirmButtonColor: '#d81b60',
        confirmButtonText: 'Explore now',
        allowOutsideClick: false,
        allowEscapeKey: false
    });
    <?php endif; ?>
});
</script>
<?php include 'includes/footer.php'; ?>
