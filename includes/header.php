<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($current_page)) $current_page = basename($_SERVER['PHP_SELF'], '.php');

$page_title = $page_title ?? 'Lechon Delights';
$script_parent = basename(dirname($_SERVER['PHP_SELF']));
$path_prefix = ($script_parent === 'admin') ? '../' : '';
$google_maps_api_key = getenv('GOOGLE_MAPS_API_KEY') ?: 'AIzaSyBET55RIjwdCs6gpVpwoPhgrLMAlqu5UWU';

$normalized_user_type = strtolower(trim((string)($_SESSION['user_type'] ?? '')));
$is_logged_in_user = !empty($_SESSION['user_id']);
$is_customer_user = $is_logged_in_user && ($normalized_user_type === '' || $normalized_user_type === 'customer' || $normalized_user_type === 'user');
$market_header_excluded_pages = ['reset_password'];
$is_market_home_header = ($script_parent !== 'admin') && !in_array($current_page, $market_header_excluded_pages, true);
$show_market_header_bottom = ($current_page === 'home');
$cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

$current_user_address = trim((string)($current_user_address ?? ($_SESSION['address'] ?? '')));
$market_header_address_display = $current_user_address !== '' ? $current_user_address : 'Select your address';

$viewer_name = trim((string)($_SESSION['full_name'] ?? ''));
$viewer_email = trim((string)($_SESSION['email'] ?? ''));
$viewer_first_name = $viewer_name !== '' ? explode(' ', $viewer_name)[0] : 'Welcome';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title . ' | Lechon Delights'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $path_prefix; ?>css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --ink:#171922; --muted:#667085; --line:#efddcd; --rose:#b3261e; --bg:#fff9f2; --card:#fff; --shadow:0 12px 30px rgba(15,23,42,.1); --primary-color:#b3261e; --primary-dark:#8f261a; --motion-ease:cubic-bezier(.22,1,.36,1); --motion-fast:.22s; --motion-base:.28s; --transition-fast:all var(--motion-fast) var(--motion-ease); --transition-fade:opacity var(--motion-fast) var(--motion-ease), visibility var(--motion-fast) var(--motion-ease), transform var(--motion-fast) var(--motion-ease); --transition-lift:transform var(--motion-fast) var(--motion-ease), box-shadow var(--motion-fast) var(--motion-ease), border-color var(--motion-fast) var(--motion-ease), background-color var(--motion-fast) var(--motion-ease), color var(--motion-fast) var(--motion-ease); }
        * { box-sizing:border-box; }
        body { margin:0; font-family:"Plus Jakarta Sans","Segoe UI",sans-serif; background:var(--bg); color:var(--ink); }
        h1,h2,h3,h4,h5,h6 { font-family:"Outfit","Plus Jakarta Sans",sans-serif; }
        .site-main { min-height:calc(100vh - 260px); }
        .site-header { position:sticky; top:0; z-index:1100; background:rgba(255,255,255,.94); backdrop-filter:blur(14px); border-bottom:1px solid var(--line); box-shadow:0 10px 24px rgba(15,23,42,.06); }
        .header-shell { max-width:1320px; margin:0 auto; padding:0 22px; }
        .logo-link { display:inline-flex; gap:12px; align-items:center; text-decoration:none; }
        .logo-icon { width:42px; height:42px; border-radius:13px; display:inline-flex; align-items:center; justify-content:center; color:#fff; background:linear-gradient(135deg,#b3261e,#ef6b2e); box-shadow:0 12px 24px rgba(179,38,30,.2); }
        .logo-copy { display:grid; gap:2px; }
        .logo-title { font-size:1.3rem; font-weight:800; color:var(--ink); line-height:1; }
        .logo-sub { font-size:.71rem; text-transform:uppercase; letter-spacing:.13em; color:#7f879a; font-weight:700; }
        .header-actions,.auth-buttons,.main-nav,.market-home-nav { display:flex; align-items:center; gap:9px; }
        .auth-buttons { gap:10px; }
        .btn-signin,.btn-register { min-height:43px; padding:0 16px; border-radius:999px; border:1px solid; text-decoration:none; font-weight:700; font-size:.9rem; display:inline-flex; align-items:center; justify-content:center; transition:var(--transition-fast); }
        .btn-signin { border-color:var(--ink); color:var(--ink); background:#fff; }
        .btn-signin:hover { background:var(--ink); color:#fff; }
        .btn-register { border-color:var(--ink); background:var(--ink); color:#fff; }
        .btn-register:hover { background:#0f1118; border-color:#0f1118; }
        .icon-btn { width:43px; height:43px; border-radius:13px; border:1px solid var(--line); background:#fff; color:#222a3d; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; transition:var(--transition-fast); position:relative; }
        .icon-btn:hover { background:var(--ink); color:#fff; border-color:var(--ink); }
        .badge { position:absolute; top:-5px; right:-5px; min-width:19px; height:19px; border-radius:999px; background:var(--rose); color:#fff; border:2px solid #fff; font-size:.68rem; font-weight:700; display:inline-flex; align-items:center; justify-content:center; padding:0 5px; }
        .standard-top { min-height:84px; display:flex; align-items:center; justify-content:space-between; gap:16px; }
        .nav-link,.market-home-link { text-decoration:none; color:#56617a; font-size:.92rem; font-weight:700; min-height:43px; padding:0 13px; border-radius:999px; border:1px solid transparent; display:inline-flex; gap:7px; align-items:center; transition:var(--transition-fast); }
        .nav-link:hover,.nav-link.active,.market-home-link:hover,.market-home-link.active { background:#fff4e8; border-color:var(--line); color:var(--ink); }
        .user-menu-wrapper,.notification-wrapper { position:relative; }
        .user-dropdown,.notification-dropdown { position:absolute; top:calc(100% + 10px); right:0; min-width:260px; background:#fff; border:1px solid var(--line); border-radius:16px; box-shadow:var(--shadow); padding:8px 0; opacity:0; visibility:hidden; transform:translateY(8px); transition:var(--transition-fade); z-index:1200; }
        .notification-dropdown { min-width:310px; }
        .user-menu-wrapper:hover .user-dropdown,.notification-wrapper:hover .notification-dropdown { opacity:1; visibility:visible; transform:translateY(0); }
        .user-dropdown-header { padding:4px 15px 11px; border-bottom:1px solid var(--line); margin-bottom:8px; }
        .user-name { font-size:1rem; font-weight:800; }
        .user-email { font-size:.84rem; color:var(--muted); }
        .user-dropdown-item { padding:10px 15px; display:flex; align-items:center; gap:10px; color:#2b3144; text-decoration:none; font-size:.9rem; font-weight:600; }
        .user-dropdown-item:hover { background:#f7f8fb; }
        .user-dropdown-item.logout-btn { border-top:1px solid var(--line); color:#b4233c; margin-top:6px; }
        .notification-header { padding:10px 13px; border-bottom:1px solid var(--line); font-weight:800; font-size:.9rem; }
        .notification-empty { padding:18px 13px; font-size:.9rem; color:var(--muted); }
        .mobile-toggle { display:none; }
        .mobile-menu-overlay { position:fixed; inset:0; background:rgba(14,20,31,.48); z-index:1290; opacity:0; visibility:hidden; transition:opacity var(--motion-fast) var(--motion-ease), visibility var(--motion-fast) var(--motion-ease); }
        .mobile-menu-overlay.active { opacity:1; visibility:visible; }
        .mobile-menu { position:fixed; top:0; right:-360px; width:min(340px,92vw); height:100vh; background:#fff; border-left:1px solid var(--line); box-shadow:-14px 0 34px rgba(15,23,42,.14); z-index:1300; transition:right var(--motion-base) var(--motion-ease); display:flex; flex-direction:column; }
        .mobile-menu.active { right:0; }
        .mobile-menu-header { padding:16px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; }
        .mobile-menu-close { width:38px; height:38px; border-radius:11px; border:1px solid var(--line); background:#fff; cursor:pointer; transition:var(--transition-fast); }
        .mobile-menu-close:hover { background:#fff4e8; border-color:#e3c8ad; }
        .mobile-nav { margin:0; padding:12px; list-style:none; display:grid; gap:4px; }
        .mobile-nav a { text-decoration:none; color:#2b3144; font-weight:700; display:flex; gap:10px; align-items:center; padding:10px 12px; border-radius:12px; transition:var(--transition-fast); }
        .mobile-nav a:hover,.mobile-nav a.active { background:#fff4e8; color:var(--ink); }
        .mobile-auth { padding:0 12px 12px; display:grid; gap:10px; }
        .market-header-top,.market-header-bottom,.market-address-panel { max-width:1320px; margin:0 auto; padding:0 22px; }
        .market-header-top { min-height:84px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
        .market-address-trigger { border:1px solid var(--line); background:#fff7ef; border-radius:999px; min-height:45px; padding:0 14px; color:#2a3042; display:inline-flex; align-items:center; gap:9px; cursor:pointer; font-size:.92rem; font-weight:600; max-width:min(100%,560px); transition:var(--transition-lift); }
        .market-address-trigger:hover { background:#fff; border-color:#e4c6aa; box-shadow:0 10px 20px rgba(15,23,42,.08); transform:translateY(-1px); }
        .market-address-trigger .address-text { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .market-address-panel { display:none; padding-bottom:12px; }
        .market-address-panel.active { display:block; }
        .market-address-card { background:#fff; border:1px solid var(--line); border-radius:18px; box-shadow:var(--shadow); padding:11px; display:grid; grid-template-columns:minmax(0,1fr) auto auto; gap:10px; }
        .market-address-input { min-height:45px; width:100%; border-radius:12px; border:1px solid #dde3ee; background:#fafbff; padding:0 13px; outline:none; }
        .market-address-locate,.market-address-apply { min-height:45px; border-radius:12px; border:1px solid var(--line); background:#fff; font-weight:700; padding:0 14px; cursor:pointer; transition:var(--transition-lift); }
        .market-address-apply { min-width:50px; background:var(--ink); color:#fff; border-color:var(--ink); }
        .market-address-locate:hover { background:#fff4e8; border-color:#e4c6aa; }
        .market-address-apply:hover { transform:translateY(-1px); box-shadow:0 12px 22px rgba(15,23,42,.14); }
        .market-header-bottom { min-height:60px; border-top:1px solid var(--line); display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; padding-bottom:10px; }
        .market-home-search-wrap { min-width:min(100%,420px); flex:0 1 420px; position:relative; }
        .market-home-search { width:100%; display:inline-flex; align-items:center; gap:10px; min-height:52px; background:#f3f5f7; border:2px solid #d8dde4; border-radius:999px; padding:0 14px; box-shadow:0 8px 20px rgba(15,23,42,.04); transition:var(--transition-lift); }
        .market-home-search i { color:#6b7280; }
        .market-home-search:focus-within, .market-home-search-wrap.is-open .market-home-search { border-color:#0284c7; box-shadow:0 0 0 2px rgba(2,132,199,.18), 0 12px 24px rgba(15,23,42,.08); background:#fff; }
        .market-home-search input { width:100%; border:none; background:transparent; outline:none; font-size:.94rem; color:#1f2333; }
        .market-search-popover { position:absolute; top:calc(100% + 8px); left:0; width:100%; background:#fff; border:1px solid #e5e7eb; border-radius:14px; box-shadow:0 20px 42px rgba(15,23,42,.18); overflow:hidden; opacity:0; visibility:hidden; transform:translateY(-4px); transition:var(--transition-fade); z-index:1250; }
        .market-home-search-wrap.is-open .market-search-popover { opacity:1; visibility:visible; transform:translateY(0); }
        .market-search-tabs { display:flex; gap:4px; padding:12px 14px 0; border-bottom:1px solid #e5e7eb; }
        .market-search-tab { appearance:none; border:none; background:transparent; color:#4b5563; font-weight:700; font-size:.94rem; padding:10px 8px 12px; border-bottom:3px solid transparent; cursor:pointer; transition:var(--transition-fast); }
        .market-search-tab:hover { color:#111827; }
        .market-search-tab.active { color:#111827; border-bottom-color:#111827; }
        .market-search-panel { display:none; padding:14px; }
        .market-search-panel.active { display:block; }
        .market-search-title { margin:0 0 10px; font-size:1.05rem; color:#111827; font-weight:800; }
        .market-search-suggestions { display:flex; gap:8px; flex-wrap:wrap; }
        .market-search-suggestion { appearance:none; border:1px solid #e5e7eb; background:#f9fafb; color:#374151; border-radius:999px; padding:7px 12px; font-size:.86rem; font-weight:700; cursor:pointer; transition:var(--transition-fast); }
        .market-search-suggestion:hover { border-color:#cbd5e1; background:#fff; color:#111827; }
        .map-modal-overlay { position:fixed; inset:0; background:rgba(8,11,18,.5); z-index:1600; display:none; align-items:center; justify-content:center; padding:16px; overflow-y:auto; }
        .map-modal-overlay.active { display:flex; }
        .map-modal { width:min(720px, 96vw); max-height:min(92vh, 92dvh); background:#fff; border-radius:18px; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 30px 80px rgba(16,24,40,.35); border:1px solid #e7d9cc; margin:auto; }
        .map-modal-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:18px 18px 10px; }
        .map-modal-title { margin:0; font-size:1.6rem; font-weight:800; color:#1f2937; }
        .map-modal-sub { margin:4px 0 0; color:#6b7280; font-size:.95rem; }
        .map-modal-close { border:none; background:transparent; width:36px; height:36px; border-radius:10px; color:#4b5563; cursor:pointer; font-size:1.2rem; }
        .map-modal-close:hover { background:#f3f4f6; color:#111827; }
        .map-modal-body { padding:0 18px 16px; overflow:auto; }
        .map-modal-input-wrap { position:relative; margin-bottom:12px; }
        .map-modal-input { width:100%; min-height:48px; border-radius:12px; border:1px solid #d8dee8; padding:0 44px 0 14px; font-size:.95rem; background:#fff; }
        .map-modal-input:focus { outline:none; border-color:#0284c7; box-shadow:0 0 0 2px rgba(2,132,199,.15); }
        .map-modal-search-btn { position:absolute; right:7px; top:50%; transform:translateY(-50%); width:34px; height:34px; border:none; background:#fff; border-radius:9px; color:#6b7280; cursor:pointer; }
        .map-modal-search-btn:hover { background:#f3f4f6; color:#111827; }
        .map-modal-map { height:min(420px, 52vh); border-radius:14px; border:1px solid #d8dee8; overflow:hidden; background:#f8fafc; }
        .map-modal-foot { border-top:1px solid #eef2f6; padding:14px 18px 18px; display:flex; justify-content:flex-end; gap:10px; }
        .map-modal-btn { min-height:48px; border:none; border-radius:12px; font-weight:800; padding:0 22px; cursor:pointer; transition:var(--transition-fast); }
        .map-modal-btn.secondary { background:#f3f4f6; color:#111827; }
        .map-modal-btn.primary { background:linear-gradient(135deg,#e11d8f,#db2777); color:#fff; }
        .map-modal-btn.secondary:hover { background:#e5e7eb; }
        .map-modal-btn.primary:hover { filter:brightness(.96); transform:translateY(-1px); }
        @media (max-width:1024px){ .main-nav,.auth-buttons{display:none;} .mobile-toggle{display:inline-flex;} .header-shell,.market-header-top,.market-header-bottom,.market-address-panel{padding-left:15px;padding-right:15px;} }
        @media (max-width:820px){ .market-address-card{grid-template-columns:1fr;} .market-home-search-wrap{min-width:100%; flex-basis:100%;} }
        @media (max-width:768px){ .logo-title{font-size:1.14rem;} .logo-sub{font-size:.66rem;} .market-address-trigger{width:100%; order:3;} .header-actions .icon-btn:not(.cart-btn):not(.mobile-toggle), .header-actions .notification-wrapper, .header-actions .user-menu-wrapper{display:none;} .map-modal-overlay{align-items:flex-start;padding:10px;} .map-modal{width:100%;max-height:calc(100dvh - 20px);} .map-modal-map{height:min(340px,42dvh);} }
    </style>
</head>
<body class="<?php echo $is_market_home_header ? 'market-body' : 'site-body'; ?>">
<?php if ($is_market_home_header): ?>
<header class="site-header market-main-header">
    <div class="market-header-top">
        <a href="<?php echo $path_prefix; ?>index.php" class="logo-link">
            <span class="logo-icon"><i class="fas fa-store"></i></span>
            <span class="logo-copy"><span class="logo-title">Lechon Delights</span><span class="logo-sub">Marketplace</span></span>
        </a>
        <button type="button" class="market-address-trigger" id="marketAddressToggle">
            <i class="fas fa-location-dot"></i><span class="address-text" id="marketAddressDisplay"><?php echo htmlspecialchars($market_header_address_display); ?></span><i class="far fa-clock"></i><span>Time ASAP</span>
        </button>
        <div class="header-actions">
            <?php if ($is_logged_in_user): ?>
            <div class="user-menu-wrapper">
                <button class="icon-btn"><i class="fas fa-user-circle"></i></button>
                <div class="user-dropdown">
                    <div class="user-dropdown-header"><div class="user-name"><?php echo htmlspecialchars($viewer_first_name); ?></div><?php if ($viewer_email !== ''): ?><div class="user-email"><?php echo htmlspecialchars($viewer_email); ?></div><?php endif; ?></div>
                    <a href="<?php echo $path_prefix; ?>my_account.php" class="user-dropdown-item"><i class="fas fa-user"></i> My Profile</a>
                    <a href="<?php echo $path_prefix; ?>my_orders.php" class="user-dropdown-item"><i class="fas fa-shopping-bag"></i> My Orders</a>
                    <a href="<?php echo $path_prefix; ?>franchise_application.php" class="user-dropdown-item"><i class="fas fa-store"></i> Apply for Business</a>
                    <?php if (isset($_SESSION['account_type']) && $_SESSION['account_type'] === 'organization'): ?>
                    <a href="<?php echo $path_prefix; ?>seller_products.php" class="user-dropdown-item"><i class="fas fa-box"></i> My Products</a>
                    <?php endif; ?>
                    <?php if ($normalized_user_type === 'admin'): ?>
                    <a href="<?php echo $path_prefix; ?>admin/index.php" class="user-dropdown-item"><i class="fas fa-gauge-high"></i> Admin Panel</a>
                    <?php endif; ?>
                    <a href="javascript:void(0);" onclick="confirmLogout()" class="user-dropdown-item logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            <?php else: ?>
            <div class="auth-buttons">
                <a href="<?php echo $path_prefix; ?>login.php" class="btn-signin">Log in</a>
                <a href="<?php echo $path_prefix; ?>login.php?tab=register" class="btn-register">Create account</a>
            </div>
            <?php endif; ?>
            <?php if ($is_customer_user): ?>
            <button class="icon-btn" id="chatBtn" onclick="location.href='<?php echo $path_prefix; ?>customer_chat.php'" title="Chat"><i class="fas fa-comment-dots"></i><span class="badge" id="chatBadge" style="display:none;">0</span></button>
            <?php endif; ?>
            <?php if ($is_logged_in_user): ?>
            <div class="notification-wrapper">
                <button class="icon-btn"><i class="fas fa-bell"></i><span class="badge" id="notificationBadge" style="display:none;">0</span></button>
                <div class="notification-dropdown" id="notificationDropdown"><div class="notification-header">Notifications</div><div class="notification-empty">No new notifications yet.</div></div>
            </div>
            <?php endif; ?>
            <button class="icon-btn cart-btn" id="cartToggle" onclick="location.href='<?php echo $path_prefix; ?>cart.php'"><i class="fas fa-shopping-cart"></i><span class="badge" id="cartBadge"><?php echo (int)$cart_count; ?></span></button>
            <button class="icon-btn mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button>
        </div>
    </div>
    <div class="market-address-panel" id="marketAddressPanel">
        <div class="market-address-card">
            <input type="text" class="market-address-input" id="marketAddressInput" placeholder="Enter your address" value="<?php echo htmlspecialchars($market_header_address_display); ?>">
            <button type="button" class="market-address-locate" id="marketLocateButton"><i class="fas fa-location-crosshairs"></i> Locate me</button>
            <button type="button" class="market-address-apply" id="marketAddressApply"><i class="fas fa-arrow-right"></i></button>
        </div>
    </div>
    <div class="map-modal-overlay" id="marketMapModal" aria-hidden="true">
        <div class="map-modal" role="dialog" aria-modal="true" aria-labelledby="mapModalTitle">
            <div class="map-modal-head">
                <div>
                    <h3 class="map-modal-title" id="mapModalTitle"><i class="fas fa-location-dot"></i> Your delivery address</h3>
                    <p class="map-modal-sub">Add address for search accuracy</p>
                </div>
                <button type="button" class="map-modal-close" id="marketMapModalClose" aria-label="Close map modal"><i class="fas fa-xmark"></i></button>
            </div>
            <div class="map-modal-body">
                <div class="map-modal-input-wrap">
                    <input type="text" class="map-modal-input" id="mapAddressInput" placeholder="Enter delivery address">
                    <button type="button" class="map-modal-search-btn" id="mapAddressSearchBtn" aria-label="Search address"><i class="fas fa-magnifying-glass"></i></button>
                </div>
                <div class="map-modal-map" id="marketMapCanvas"></div>
            </div>
            <div class="map-modal-foot">
                <button type="button" class="map-modal-btn secondary" id="marketMapUseCurrent"><i class="fas fa-crosshairs"></i> Use current</button>
                <button type="button" class="map-modal-btn primary" id="marketMapApplyBtn">Find food</button>
            </div>
        </div>
    </div>
    <?php if ($show_market_header_bottom): ?>
    <div class="market-header-bottom">
        <nav class="market-home-nav">
            <a href="<?php echo $path_prefix; ?>index.php#marketplaceStores" class="market-home-link active"><i class="fas fa-motorcycle"></i> Delivery</a>
            <a href="<?php echo $path_prefix; ?>index.php#marketplaceStores" class="market-home-link"><i class="fas fa-shop"></i> Shops</a>
        </nav>
        <div class="market-home-search-wrap" id="marketHeaderSearchWrap">
            <label class="market-home-search" for="marketHeaderSearch"><i class="fas fa-magnifying-glass"></i><input type="search" id="marketHeaderSearch" placeholder="Search for restaurants, cuisines, and dishes" autocomplete="off"></label>
            <div class="market-search-popover" id="marketSearchPopover">
                <div class="market-search-tabs">
                    <button type="button" class="market-search-tab active" data-tab="all">All</button>
                    <button type="button" class="market-search-tab" data-tab="delivery">Delivery</button>
                    <button type="button" class="market-search-tab" data-tab="pickup">Pick-up</button>
                    <button type="button" class="market-search-tab" data-tab="shops">Shops</button>
                </div>
                <div class="market-search-panel active" data-panel="all">
                    <p class="market-search-title">Popular searches</p>
                    <div class="market-search-suggestions">
                        <button type="button" class="market-search-suggestion" data-term="Lechon belly">Lechon belly</button>
                        <button type="button" class="market-search-suggestion" data-term="Whole lechon">Whole lechon</button>
                        <button type="button" class="market-search-suggestion" data-term="Cavite">Cavite</button>
                        <button type="button" class="market-search-suggestion" data-term="Top rated">Top rated</button>
                    </div>
                </div>
                <div class="market-search-panel" data-panel="delivery">
                    <p class="market-search-title">Delivery picks</p>
                    <div class="market-search-suggestions">
                        <button type="button" class="market-search-suggestion" data-term="Fast delivery">Fast delivery</button>
                        <button type="button" class="market-search-suggestion" data-term="Live menu">Live menu</button>
                    </div>
                </div>
                <div class="market-search-panel" data-panel="pickup">
                    <p class="market-search-title">Pick-up searches</p>
                    <div class="market-search-suggestions">
                        <button type="button" class="market-search-suggestion" data-term="Pickup branch">Pickup branch</button>
                        <button type="button" class="market-search-suggestion" data-term="Dasmarinas">Dasmarinas</button>
                    </div>
                </div>
                <div class="market-search-panel" data-panel="shops">
                    <p class="market-search-title">Shops</p>
                    <div class="market-search-suggestions">
                        <button type="button" class="market-search-suggestion" data-term="Partner store">Partner store</button>
                        <button type="button" class="market-search-suggestion" data-term="Marketplace seller">Marketplace seller</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</header>
<?php else: ?>
<header class="site-header standard-header">
    <div class="header-shell standard-top">
        <a href="<?php echo $path_prefix; ?>index.php" class="logo-link">
            <span class="logo-icon"><i class="fas fa-store"></i></span>
            <span class="logo-copy"><span class="logo-title">Lechon Delights</span><span class="logo-sub">Marketplace</span></span>
        </a>
        <nav class="main-nav">
            <a href="<?php echo $path_prefix; ?>index.php" class="nav-link <?php echo $current_page === 'home' ? 'active' : ''; ?>"><i class="fas fa-house"></i> Home</a>
            <a href="<?php echo $path_prefix; ?>menu.php" class="nav-link <?php echo $current_page === 'menu' ? 'active' : ''; ?>"><i class="fas fa-utensils"></i> Menu</a>
            <a href="<?php echo $path_prefix; ?>preorder.php" class="nav-link <?php echo $current_page === 'preorder' ? 'active' : ''; ?>"><i class="fas fa-calendar-check"></i> Pre-order</a>
            <a href="<?php echo $path_prefix; ?>locations.php" class="nav-link <?php echo $current_page === 'locations' ? 'active' : ''; ?>"><i class="fas fa-location-dot"></i> Stores</a>
            <a href="<?php echo $path_prefix; ?>about.php" class="nav-link <?php echo $current_page === 'about' ? 'active' : ''; ?>"><i class="fas fa-book-open"></i> Our Story</a>
            <a href="<?php echo $path_prefix; ?>faq.php" class="nav-link <?php echo $current_page === 'faq' ? 'active' : ''; ?>"><i class="fas fa-circle-question"></i> FAQ</a>
        </nav>
        <div class="header-actions">
            <?php if ($is_logged_in_user): ?>
            <div class="user-menu-wrapper">
                <button class="icon-btn"><i class="fas fa-user-circle"></i></button>
                <div class="user-dropdown">
                    <div class="user-dropdown-header"><div class="user-name"><?php echo htmlspecialchars($viewer_first_name); ?></div><?php if ($viewer_email !== ''): ?><div class="user-email"><?php echo htmlspecialchars($viewer_email); ?></div><?php endif; ?></div>
                    <a href="<?php echo $path_prefix; ?>my_account.php" class="user-dropdown-item"><i class="fas fa-user"></i> My Profile</a>
                    <a href="<?php echo $path_prefix; ?>my_orders.php" class="user-dropdown-item"><i class="fas fa-shopping-bag"></i> My Orders</a>
                    <a href="<?php echo $path_prefix; ?>franchise_application.php" class="user-dropdown-item"><i class="fas fa-store"></i> Apply for Business</a>
                    <?php if (isset($_SESSION['account_type']) && $_SESSION['account_type'] === 'organization'): ?>
                    <a href="<?php echo $path_prefix; ?>seller_products.php" class="user-dropdown-item"><i class="fas fa-box"></i> My Products</a>
                    <?php endif; ?>
                    <?php if ($normalized_user_type === 'admin'): ?>
                    <a href="<?php echo $path_prefix; ?>admin/index.php" class="user-dropdown-item"><i class="fas fa-gauge-high"></i> Admin Panel</a>
                    <?php endif; ?>
                    <a href="javascript:void(0);" onclick="confirmLogout()" class="user-dropdown-item logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            <?php else: ?>
            <div class="auth-buttons">
                <a href="<?php echo $path_prefix; ?>login.php" class="btn-signin">Log in</a>
                <a href="<?php echo $path_prefix; ?>login.php?tab=register" class="btn-register">Create account</a>
            </div>
            <?php endif; ?>
            <?php if ($is_customer_user): ?>
            <button class="icon-btn" id="chatBtn" onclick="location.href='<?php echo $path_prefix; ?>customer_chat.php'" title="Chat"><i class="fas fa-comment-dots"></i><span class="badge" id="chatBadge" style="display:none;">0</span></button>
            <?php endif; ?>
            <button class="icon-btn cart-btn" id="cartToggle" onclick="location.href='<?php echo $path_prefix; ?>cart.php'"><i class="fas fa-shopping-cart"></i><span class="badge" id="cartBadge"><?php echo (int)$cart_count; ?></span></button>
            <button class="icon-btn mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button>
        </div>
    </div>
</header>
<?php endif; ?>

<div class="mobile-menu-overlay" id="mobileOverlay"></div>
<aside class="mobile-menu" id="mobileMenu">
    <div class="mobile-menu-header">
        <a href="<?php echo $path_prefix; ?>index.php" class="logo-link">
            <span class="logo-icon" style="width:38px;height:38px;font-size:.88rem;"><i class="fas fa-store"></i></span>
            <span class="logo-copy"><span class="logo-title" style="font-size:1.04rem;">Lechon Delights</span><span class="logo-sub">Marketplace</span></span>
        </a>
        <button class="mobile-menu-close" id="mobileMenuClose"><i class="fas fa-times"></i></button>
    </div>
    <ul class="mobile-nav">
        <li><a href="<?php echo $path_prefix; ?>index.php" class="<?php echo $current_page === 'home' ? 'active' : ''; ?>"><i class="fas fa-house"></i> Home</a></li>
        <li><a href="<?php echo $path_prefix; ?>menu.php" class="<?php echo $current_page === 'menu' ? 'active' : ''; ?>"><i class="fas fa-utensils"></i> Menu</a></li>
        <li><a href="<?php echo $path_prefix; ?>preorder.php" class="<?php echo $current_page === 'preorder' ? 'active' : ''; ?>"><i class="fas fa-calendar-check"></i> Pre-order</a></li>
        <li><a href="<?php echo $path_prefix; ?>locations.php" class="<?php echo $current_page === 'locations' ? 'active' : ''; ?>"><i class="fas fa-location-dot"></i> Stores</a></li>
        <li><a href="<?php echo $path_prefix; ?>about.php" class="<?php echo $current_page === 'about' ? 'active' : ''; ?>"><i class="fas fa-book-open"></i> Our Story</a></li>
        <li><a href="<?php echo $path_prefix; ?>faq.php" class="<?php echo $current_page === 'faq' ? 'active' : ''; ?>"><i class="fas fa-circle-question"></i> FAQ</a></li>
        <?php if ($is_logged_in_user): ?>
        <li><a href="<?php echo $path_prefix; ?>my_account.php"><i class="fas fa-user"></i> My Profile</a></li>
        <li><a href="<?php echo $path_prefix; ?>my_orders.php"><i class="fas fa-bag-shopping"></i> My Orders</a></li>
        <li><a href="<?php echo $path_prefix; ?>franchise_application.php"><i class="fas fa-briefcase"></i> Business</a></li>
        <li><a href="javascript:void(0);" onclick="confirmLogout()"><i class="fas fa-right-from-bracket"></i> Logout</a></li>
        <?php endif; ?>
    </ul>
    <?php if (!$is_logged_in_user): ?>
    <div class="mobile-auth">
        <a href="<?php echo $path_prefix; ?>login.php" class="btn-signin" style="text-align:center;">Log in</a>
        <a href="<?php echo $path_prefix; ?>login.php?tab=register" class="btn-register" style="text-align:center;">Create account</a>
    </div>
    <?php endif; ?>
</aside>

<main class="site-main">
<script>
function confirmLogout() {
    const logoutUrl = '<?php echo $path_prefix; ?>logout.php';
    if (typeof Swal !== 'undefined') {
        Swal.fire({ title: 'Log out now?', text: 'You can sign in again anytime.', icon: 'question', showCancelButton: true, confirmButtonColor: '#171922', cancelButtonColor: '#98a2b3', confirmButtonText: 'Yes, log out' }).then((r) => { if (r.isConfirmed) window.location.href = logoutUrl; });
        return;
    }
    if (confirm('Log out now?')) window.location.href = logoutUrl;
}

document.addEventListener('DOMContentLoaded', function () {
    const siteHeader = document.querySelector('.site-header');
    const mobileToggle = document.getElementById('mobileToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileOverlay = document.getElementById('mobileOverlay');
    const mobileMenuClose = document.getElementById('mobileMenuClose');

    const showSwalError = function (message, title) {
        const alertTitle = title || 'Error';
        const alertMessage = message || 'Please check your input and try again.';
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: alertTitle,
                text: alertMessage,
                confirmButtonColor: '#171922'
            });
            return;
        }
        alert(alertTitle + ': ' + alertMessage);
    };

    const getFieldLabel = function (field) {
        if (!field) return 'This field';
        if (field.dataset && field.dataset.label) return field.dataset.label.trim();
        if (field.getAttribute('aria-label')) return field.getAttribute('aria-label').trim();
        if (field.id) {
            const linkedLabel = document.querySelector('label[for="' + field.id.replace(/"/g, '\\"') + '"]');
            if (linkedLabel) return linkedLabel.textContent.replace('*', '').trim();
        }
        if (field.name) {
            return field.name.replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim().replace(/\b\w/g, function (c) { return c.toUpperCase(); });
        }
        return 'This field';
    };

    const getValidationMessage = function (field) {
        if (!field || !field.validity) return 'Please complete the form.';
        if (field.validity.valueMissing) return getFieldLabel(field) + ' is required.';
        if (field.validity.typeMismatch) return 'Please enter a valid ' + getFieldLabel(field).toLowerCase() + '.';
        if (field.validity.tooShort) return getFieldLabel(field) + ' is too short.';
        if (field.validity.tooLong) return getFieldLabel(field) + ' is too long.';
        if (field.validity.patternMismatch) return field.title ? field.title : 'Please follow the required format for ' + getFieldLabel(field).toLowerCase() + '.';
        if (field.validity.rangeUnderflow || field.validity.rangeOverflow) return 'Please enter a valid value for ' + getFieldLabel(field).toLowerCase() + '.';
        if (field.validity.stepMismatch) return 'Please enter a valid increment for ' + getFieldLabel(field).toLowerCase() + '.';
        return field.validationMessage || ('Please check ' + getFieldLabel(field).toLowerCase() + '.');
    };

    const showFieldValidationError = function (field) {
        const message = getValidationMessage(field);
        showSwalError(message, 'Missing or Invalid Field');
        if (field && typeof field.focus === 'function') {
            setTimeout(function () { field.focus(); }, 60);
        }
    };

    window.showSwalError = showSwalError;

    const forms = Array.from(document.querySelectorAll('form'));
    forms.forEach(function (form) {
        if (!form || form.dataset.swalValidate === 'off') return;

        form.addEventListener('invalid', function (event) {
            event.preventDefault();
        }, true);

        form.addEventListener('submit', function (event) {
            if (form.dataset.swalValidate === 'off') return;
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                const invalidField = form.querySelector(':invalid');
                showFieldValidationError(invalidField);
            }
        });
    });

    const syncHeaderOffset = () => {
        if (!siteHeader) return;
        const height = Math.max(72, Math.ceil(siteHeader.getBoundingClientRect().height || 0));
        document.documentElement.style.setProperty('--site-header-offset', height + 'px');
    };
    const scheduleHeaderOffsetSync = () => requestAnimationFrame(syncHeaderOffset);

    syncHeaderOffset();
    window.addEventListener('resize', scheduleHeaderOffsetSync, { passive: true });
    if (siteHeader && 'ResizeObserver' in window) {
        const headerResizeObserver = new ResizeObserver(scheduleHeaderOffsetSync);
        headerResizeObserver.observe(siteHeader);
    }

    const openMenu = () => { if (!mobileMenu || !mobileOverlay) return; mobileMenu.classList.add('active'); mobileOverlay.classList.add('active'); document.body.style.overflow = 'hidden'; };
    const closeMenu = () => {
        if (!mobileMenu || !mobileOverlay) return;
        mobileMenu.classList.remove('active');
        mobileOverlay.classList.remove('active');
        if (marketMapModal && marketMapModal.classList.contains('active')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    };
    if (mobileToggle) mobileToggle.addEventListener('click', openMenu);
    if (mobileMenuClose) mobileMenuClose.addEventListener('click', closeMenu);
    if (mobileOverlay) mobileOverlay.addEventListener('click', closeMenu);

    const marketAddressToggle = document.getElementById('marketAddressToggle');
    const marketAddressPanel = document.getElementById('marketAddressPanel');
    const marketAddressInput = document.getElementById('marketAddressInput');
    const marketAddressDisplay = document.getElementById('marketAddressDisplay');
    const marketAddressApply = document.getElementById('marketAddressApply');
    const marketLocateButton = document.getElementById('marketLocateButton');
    const marketMapModal = document.getElementById('marketMapModal');
    const marketMapModalClose = document.getElementById('marketMapModalClose');
    const mapAddressInput = document.getElementById('mapAddressInput');
    const mapAddressSearchBtn = document.getElementById('mapAddressSearchBtn');
    const marketMapUseCurrent = document.getElementById('marketMapUseCurrent');
    const marketMapApplyBtn = document.getElementById('marketMapApplyBtn');
    const marketHeaderSearchWrap = document.getElementById('marketHeaderSearchWrap');
    const marketHeaderSearch = document.getElementById('marketHeaderSearch');
    const marketSearchPopover = document.getElementById('marketSearchPopover');
    const marketSearchTabs = Array.from(document.querySelectorAll('.market-search-tab'));
    const marketSearchPanels = Array.from(document.querySelectorAll('.market-search-panel'));
    const marketSearchSuggestions = Array.from(document.querySelectorAll('.market-search-suggestion'));
    const googleMapsApiKey = <?php echo json_encode((string)$google_maps_api_key); ?>;
    const defaultMapCoords = { lat: 14.3294, lng: 120.9367 };
    let marketMap = null;
    let marketMarker = null;
    let marketGeocoder = null;
    let googleMapsLoaderPromise = null;
    let googleMapsModules = null;
    let pendingMapAddress = '';

    // Keep the fixed modal at document level so sticky/header effects do not clip it.
    if (marketMapModal && marketMapModal.parentElement !== document.body) {
        document.body.appendChild(marketMapModal);
    }

    const applyAddress = () => {
        if (!marketAddressInput || !marketAddressDisplay) return;
        const value = marketAddressInput.value.trim();
        if (!value) {
            showSwalError('Please enter your delivery address first.', 'Address Required');
            return;
        }
        marketAddressDisplay.textContent = value;
        try { localStorage.setItem('market_address', value); } catch (e) {}
        if (marketAddressPanel) marketAddressPanel.classList.remove('active');
        scheduleHeaderOffsetSync();
    };

    const ensureGoogleMapsLoaded = function () {
        if (window.google && window.google.maps) return Promise.resolve(true);
        if (googleMapsLoaderPromise) return googleMapsLoaderPromise;
        if (!googleMapsApiKey) {
            showSwalError('Google Maps API key is missing. Please configure GOOGLE_MAPS_API_KEY.', 'Map Unavailable');
            return Promise.resolve(false);
        }
        googleMapsLoaderPromise = new Promise(function (resolve) {
            const existingScript = document.querySelector('script[data-google-maps-modal="1"]');
            if (existingScript) {
                existingScript.addEventListener('load', function () { resolve(!!(window.google && window.google.maps)); }, { once: true });
                existingScript.addEventListener('error', function () { resolve(false); }, { once: true });
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(googleMapsApiKey) + '&v=weekly&loading=async';
            script.async = true;
            script.defer = true;
            script.dataset.googleMapsModal = '1';
            script.onload = function () { resolve(!!(window.google && window.google.maps)); };
            script.onerror = function () { resolve(false); };
            document.head.appendChild(script);
        });

        return googleMapsLoaderPromise;
    };

    const ensureGoogleMapsModules = function () {
        return ensureGoogleMapsLoaded().then(function (isLoaded) {
            if (!isLoaded || !window.google || !google.maps || typeof google.maps.importLibrary !== 'function') return null;
            if (googleMapsModules) return googleMapsModules;
            return Promise.all([
                google.maps.importLibrary('maps'),
                google.maps.importLibrary('marker')
            ]).then(function (libraries) {
                googleMapsModules = {
                    maps: libraries[0] || {},
                    marker: libraries[1] || {}
                };
                return googleMapsModules;
            }).catch(function () {
                return null;
            });
        });
    };

    const toLatLngLiteral = function (position) {
        if (!position) return null;
        if (typeof position.lat === 'function' && typeof position.lng === 'function') {
            return { lat: position.lat(), lng: position.lng() };
        }
        if (typeof position.lat === 'number' && typeof position.lng === 'number') {
            return { lat: position.lat, lng: position.lng };
        }
        return null;
    };

    const getMarkerPosition = function () {
        if (!marketMarker) return null;
        if (typeof marketMarker.getPosition === 'function') {
            return toLatLngLiteral(marketMarker.getPosition());
        }
        if (Object.prototype.hasOwnProperty.call(marketMarker, 'position') || marketMarker.position) {
            return toLatLngLiteral(marketMarker.position);
        }
        return null;
    };

    const setMarkerPosition = function (point) {
        if (!marketMarker || !point) return;
        if (typeof marketMarker.setPosition === 'function') {
            marketMarker.setPosition(point);
            return;
        }
        marketMarker.position = point;
    };

    const reverseGeocode = function (lat, lng) {
        if (!marketGeocoder || !window.google || !google.maps) return Promise.resolve('');
        return new Promise(function (resolve) {
            marketGeocoder.geocode({ location: { lat: lat, lng: lng } }, function (results, status) {
                if (status === 'OK' && Array.isArray(results) && results.length && results[0].formatted_address) {
                    resolve(results[0].formatted_address);
                    return;
                }
                resolve('');
            });
        });
    };

    const centerMapAt = function (lat, lng, zoomLevel, shouldReverseLookup) {
        if (!marketMap || !marketMarker) return;
        const nextZoom = zoomLevel || 16;
        const point = { lat: lat, lng: lng };
        marketMap.setCenter(point);
        marketMap.setZoom(nextZoom);
        setMarkerPosition(point);
        if (shouldReverseLookup && mapAddressInput) {
            reverseGeocode(lat, lng).then(function (label) {
                if (label) {
                    mapAddressInput.value = label;
                } else {
                    mapAddressInput.value = 'Lat ' + lat.toFixed(5) + ', Lng ' + lng.toFixed(5);
                }
            });
        }
    };

    const ensureMarketMap = function () {
        if (!marketMapModal || !document.getElementById('marketMapCanvas')) return Promise.resolve(false);
        if (marketMap) return Promise.resolve(true);

        return ensureGoogleMapsModules().then(function (modules) {
            if (!modules || !window.google || !google.maps) {
                showSwalError('Google Maps is unavailable right now. Please refresh and try again.', 'Map Unavailable');
                return false;
            }

            const MapConstructor = modules.maps && modules.maps.Map ? modules.maps.Map : google.maps.Map;
            const AdvancedMarkerConstructor = modules.marker && modules.marker.AdvancedMarkerElement ? modules.marker.AdvancedMarkerElement : null;
            if (typeof MapConstructor !== 'function' || typeof AdvancedMarkerConstructor !== 'function') {
                showSwalError('Google Maps marker library could not be initialized.', 'Map Unavailable');
                return false;
            }

            marketGeocoder = new google.maps.Geocoder();
            marketMap = new MapConstructor(document.getElementById('marketMapCanvas'), {
                center: defaultMapCoords,
                zoom: 15,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
                mapId: 'DEMO_MAP_ID'
            });
            marketMarker = new AdvancedMarkerConstructor({
                position: defaultMapCoords,
                map: marketMap,
                title: 'Delivery location',
                gmpDraggable: true
            });

            marketMap.addListener('click', function (event) {
                if (!event || !event.latLng) return;
                centerMapAt(event.latLng.lat(), event.latLng.lng(), marketMap.getZoom(), true);
            });

            marketMarker.addListener('dragend', function () {
                const markerPos = getMarkerPosition();
                if (!markerPos) return;
                centerMapAt(markerPos.lat, markerPos.lng, marketMap.getZoom(), true);
            });

            return true;
        });
    };

    const openMapModal = function () {
        if (!marketMapModal) return;
        pendingMapAddress = marketAddressInput ? marketAddressInput.value.trim() : '';
        if (mapAddressInput) mapAddressInput.value = pendingMapAddress;
        marketMapModal.classList.add('active');
        marketMapModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        ensureMarketMap().then(function (isReady) {
            if (!isReady) {
                closeMapModal();
                return;
            }
            setTimeout(function () {
                if (marketMap && window.google && google.maps && google.maps.event) {
                    google.maps.event.trigger(marketMap, 'resize');
                    const markerPos = getMarkerPosition();
                    if (markerPos) marketMap.setCenter(markerPos);
                }
                if (mapAddressInput) mapAddressInput.focus();
            }, 70);
        });
    };

    const closeMapModal = function () {
        if (!marketMapModal) return;
        marketMapModal.classList.remove('active');
        marketMapModal.setAttribute('aria-hidden', 'true');
        if (mobileMenu && mobileMenu.classList.contains('active')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    };

    const searchAddressOnMap = function () {
        if (!mapAddressInput) return;
        const q = mapAddressInput.value.trim();
        if (!q) {
            showSwalError('Please type an address to search.', 'Address Required');
            return;
        }
        ensureMarketMap().then(function (isReady) {
            if (!isReady || !marketGeocoder) return;
            marketGeocoder.geocode({ address: q }, function (results, status) {
                if (status === 'REQUEST_DENIED') {
                    showSwalError('Google Maps request was denied. Enable billing and required Maps APIs for your key.', 'Google Maps Setup Required');
                    return;
                }
                if (status !== 'OK' || !Array.isArray(results) || !results.length || !results[0].geometry || !results[0].geometry.location) {
                    showSwalError('No matching address found. Try a more specific location.', 'Address Not Found');
                    return;
                }
                const location = results[0].geometry.location;
                centerMapAt(location.lat(), location.lng(), 16, false);
                if (results[0].formatted_address) mapAddressInput.value = results[0].formatted_address;
            });
        });
    };

    if (marketAddressInput && marketAddressDisplay) {
        try {
            const saved = localStorage.getItem('market_address');
            if (saved) { marketAddressInput.value = saved; marketAddressDisplay.textContent = saved; }
        } catch (e) {}
    }

    if (marketAddressToggle && marketAddressPanel) {
        marketAddressToggle.addEventListener('click', function () {
            marketAddressPanel.classList.toggle('active');
            if (marketAddressPanel.classList.contains('active') && marketAddressInput) { marketAddressInput.focus(); marketAddressInput.select(); }
            scheduleHeaderOffsetSync();
        });
    }
    if (marketAddressApply) marketAddressApply.addEventListener('click', applyAddress);
    if (marketAddressInput) marketAddressInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); applyAddress(); } });

    if (marketLocateButton) {
        marketLocateButton.addEventListener('click', function () {
            openMapModal();
        });
    }

    if (marketMapModalClose) marketMapModalClose.addEventListener('click', closeMapModal);
    if (marketMapModal) {
        marketMapModal.addEventListener('click', function (event) {
            if (event.target === marketMapModal) closeMapModal();
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && marketMapModal && marketMapModal.classList.contains('active')) {
            closeMapModal();
        }
    });

    if (mapAddressSearchBtn) mapAddressSearchBtn.addEventListener('click', searchAddressOnMap);
    if (mapAddressInput) {
        mapAddressInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchAddressOnMap();
            }
        });
    }

    if (marketMapUseCurrent) {
        marketMapUseCurrent.addEventListener('click', function () {
            if (!navigator.geolocation) {
                showSwalError('Browser geolocation is not supported on this device.', 'Geolocation Unavailable');
                return;
            }
            ensureMarketMap().then(function (isReady) {
                if (!isReady) return;
                navigator.geolocation.getCurrentPosition(function (position) {
                    centerMapAt(position.coords.latitude, position.coords.longitude, 16, true);
                }, function () {
                    showSwalError('Location access was denied. Please allow location permission.', 'Geolocation Blocked');
                }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
            });
        });
    }

    if (marketMapApplyBtn) {
        marketMapApplyBtn.addEventListener('click', function () {
            if (!marketAddressInput || !marketAddressDisplay) return;
            const selected = mapAddressInput && mapAddressInput.value ? mapAddressInput.value.trim() : '';
            if (!selected) {
                showSwalError('Select an address on the map first.', 'Address Required');
                return;
            }
            marketAddressInput.value = selected;
            applyAddress();
            closeMapModal();
        });
    }

    if (marketHeaderSearchWrap && marketHeaderSearch && marketSearchPopover) {
        const setSearchTab = function (tab) {
            marketSearchTabs.forEach(function (button) {
                button.classList.toggle('active', button.dataset.tab === tab);
            });
            marketSearchPanels.forEach(function (panel) {
                panel.classList.toggle('active', panel.dataset.panel === tab);
            });
        };

        const openSearchPopover = function () {
            marketHeaderSearchWrap.classList.add('is-open');
        };

        const closeSearchPopover = function () {
            marketHeaderSearchWrap.classList.remove('is-open');
        };

        marketHeaderSearch.addEventListener('focus', openSearchPopover);
        marketHeaderSearch.addEventListener('input', openSearchPopover);
        marketHeaderSearch.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeSearchPopover();
        });

        marketSearchTabs.forEach(function (button) {
            button.addEventListener('click', function () {
                setSearchTab(button.dataset.tab || 'all');
            });
        });

        marketSearchSuggestions.forEach(function (button) {
            button.addEventListener('click', function () {
                const term = (button.dataset.term || '').trim();
                if (!term) return;
                marketHeaderSearch.value = term;
                marketHeaderSearch.dispatchEvent(new Event('input', { bubbles: true }));
                closeSearchPopover();
                marketHeaderSearch.focus();
            });
        });

        document.addEventListener('click', function (event) {
            if (!marketHeaderSearchWrap.contains(event.target)) closeSearchPopover();
        });
    }

    document.addEventListener('click', function (event) {
        if (!marketAddressPanel || !marketAddressPanel.classList.contains('active')) return;
        const inPanel = marketAddressPanel.contains(event.target);
        const inToggle = marketAddressToggle && marketAddressToggle.contains(event.target);
        if (!inPanel && !inToggle) {
            marketAddressPanel.classList.remove('active');
            scheduleHeaderOffsetSync();
        }
    });
});
</script>
