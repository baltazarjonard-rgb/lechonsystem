<?php
$current_page = 'locations';
$page_title = "Store Locations | Find Lechon Delights Near You";
require_once 'includes/config.php';
include 'includes/header.php';

// You can connect this to your database later
// For now, we'll use sample data
$store_categories = [
    'Head Office' => [
        [
            'name' => 'Baclaran Head Office',
            'address' => '551 Service Road, Roxas Blvd., Baclaran Parañaque City',
            'phone' => '',
            'hours' => '8:00 AM - 8:00 PM',
            'delivery' => true
        ]
    ],
    'Our Stores and Outlets' => [
        [
            'name' => 'Roces Branch DELIVERY',
            'address' => '49 Don A. Roces Corner Scout Reyes, Quezon City',
            'phone' => '8376-1818',
            'hours' => '8:00 AM - 8:00 PM',
            'delivery' => true
        ],
        [
            'name' => 'Commonwealth Branch',
            'address' => '77 Fairview Avenue, Fairview Subdivision, Quezon City',
            'phone' => '8939-1221',
            'hours' => '8:00 AM - 8:00 PM',
            'delivery' => true
        ],
        [
            'name' => 'Marcos Highway Branch',
            'address' => '24 Marcos Hiway Corner Pambuli Street, Marikina City',
            'phone' => '8851-2987',
            'hours' => '8:00 AM - 8:00 PM',
            'delivery' => true
        ],
        [
            'name' => 'Pasig Branch',
            'address' => 'E. Rodriguez Jr. Avenue Corner C.J. Caparas St., Brgy. Ugong Pasig City',
            'phone' => '8939-1222',
            'hours' => '8:00 AM - 8:00 PM',
            'delivery' => true
        ],
        [
            'name' => 'General Trias, Cavite Branch',
            'address' => '9002 Governor\'s Drive, Manggahan, General Trias Cavite',
            'phone' => '0917-887-2168',
            'hours' => '8:00 AM - 8:00 PM',
            'delivery' => true
        ]
    ],
    'Kiosks' => [
        [
            'name' => 'BF Aguirre, Paranaque Branch',
            'address' => '312 Aguirre Avenue, Phase 3, BF Homes, Paranaque City',
            'phone' => '8851-2988',
            'hours' => '9:00 AM - 7:00 PM',
            'delivery' => false
        ],
        [
            'name' => 'Cash and Carry, Makati Branch',
            'address' => '20 Filmore St., Palanan, Makati City',
            'phone' => '8939-1223',
            'hours' => '9:00 AM - 7:00 PM',
            'delivery' => false
        ]
    ],
    'SM Food Court Outlets' => [
        [
            'name' => 'Manila Doctors Hospital Branch',
            'address' => '667 United Nations Ave, Ermita, Manila',
            'phone' => '8939-1224',
            'hours' => '10:00 AM - 8:00 PM',
            'delivery' => false
        ],
        [
            'name' => 'SM San Lazaro Branch',
            'address' => 'F. Huertas cor A. H. Lacson Sts, Sta Cruz Manila',
            'phone' => '8851-2989',
            'hours' => '10:00 AM - 9:00 PM',
            'delivery' => false
        ]
    ]
];

// Append approved franchise partner stores from database
$franchise_partner_stores = [];
$franchise_store_query = "SELECT store_name, address, city, province, phone, opening_hours, email
                          FROM store_locations
                          WHERE is_active = 1
                            AND (
                                LOWER(email) NOT LIKE '%@lechondelights.com'
                                OR email LIKE 'franchise+%@lechondelights.local'
                            )
                          ORDER BY store_name";
$franchise_store_result = mysqli_query($conn, $franchise_store_query);
if ($franchise_store_result) {
    while ($row = mysqli_fetch_assoc($franchise_store_result)) {
        $full_address = trim((string)$row['address']);
        $city = trim((string)$row['city']);
        $province = trim((string)$row['province']);
        $suffix = trim($city . ($province !== '' ? ', ' . $province : ''));
        if ($suffix !== '' && stripos($full_address, $suffix) === false) {
            $full_address = trim($full_address . ', ' . $suffix, ', ');
        }

        $franchise_partner_stores[] = [
            'name' => $row['store_name'],
            'address' => $full_address,
            'phone' => $row['phone'],
            'hours' => $row['opening_hours'],
            'delivery' => true
        ];
    }
    mysqli_free_result($franchise_store_result);
}

if (!empty($franchise_partner_stores)) {
    $store_categories['Franchise Partner Stores'] = $franchise_partner_stores;
}

$total_store_count = 0;
foreach ($store_categories as $stores) {
    $total_store_count += count($stores);
}
?>

<!-- Hero Section -->
<section class="page-header">
    <div class="container">
        <h1>Lechon goodness in every neighborhood</h1>
        <p>With over 20 stores across Metro Manila, Lechon Delights brings our famous roast lechon closer to you. Find your nearest branch and enjoy a taste of Filipino tradition, making every meal a celebration.</p>
    </div>
</section>

<!-- Store Locations Content -->
<section class="stores-content">
    <div class="container">
        <!-- Search Bar -->
        <div class="store-search">
            <input type="text" id="storeSearch" placeholder="Search stores by location or name...">
            <button type="button" id="searchStoreBtn"><i class="fas fa-search"></i></button>
        </div>

        <!-- Store Count -->
        <div class="store-count">
            <p><i class="fas fa-store"></i> <span id="totalStores"><?php echo (int)$total_store_count; ?></span> Stores & Outlets Available</p>
        </div>
        <div class="nearest-store-notice" id="nearestStoreNotice" style="display: none;"></div>

        <!-- Store Categories -->
        <?php foreach ($store_categories as $category => $stores): ?>
        <div class="store-category" id="<?php echo strtolower(str_replace(' ', '-', $category)); ?>">
            <h2 class="category-title"><?php echo $category; ?></h2>
            <div class="stores-grid">
                <?php foreach ($stores as $store): ?>
                 <div class="store-card"
                     data-store-name="<?php echo htmlspecialchars($store['name']); ?>"
                     data-store-address="<?php echo htmlspecialchars($store['address']); ?>">
                    <div class="store-header">
                        <h3><?php echo $store['name']; ?></h3>
                        <?php if ($store['delivery']): ?>
                        <span class="delivery-badge"><i class="fas fa-truck"></i> DELIVERY</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="store-info">
                        <div class="info-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <p><?php echo $store['address']; ?></p>
                        </div>
                        
                        <?php if ($store['phone']): ?>
                        <div class="info-item">
                            <i class="fas fa-phone"></i>
                            <p><?php echo $store['phone']; ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-item">
                            <i class="fas fa-clock"></i>
                            <p><?php echo $store['hours']; ?></p>
                        </div>
                    </div>
                    
                    <div class="store-actions">
                        <button class="btn btn-outline get-directions-btn" 
                                data-address="<?php echo htmlspecialchars($store['address']); ?>"
                                data-name="<?php echo htmlspecialchars($store['name']); ?>">
                            <i class="fas fa-directions"></i> Get Directions
                        </button>
                        
                        <?php if ($store['phone']): ?>
                        <button class="btn btn-primary call-store-btn" data-phone="<?php echo $store['phone']; ?>">
                            <i class="fas fa-phone"></i> Call Now
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Delivery Information -->
        <div class="delivery-info-box">
            <h3><i class="fas fa-info-circle"></i> Delivery Information</h3>
            <div class="delivery-details">
                <div class="delivery-item">
                    <h4>Metro Manila Delivery</h4>
                    <p>₱200 delivery fee for orders within Metro Manila</p>
                    <p class="delivery-time"><i class="fas fa-clock"></i> 2-3 hours delivery time</p>
                </div>
                <div class="delivery-item">
                    <h4>Outside Metro Manila</h4>
                    <p>₱500 delivery fee for provincial orders</p>
                    <p class="delivery-time"><i class="fas fa-clock"></i> 4-6 hours delivery time</p>
                </div>
                <div class="delivery-item">
                    <h4>Store Pickup</h4>
                    <p>Ready in 1 hour. No additional fees.</p>
                    <p class="delivery-time"><i class="fas fa-clock"></i> Order ahead for faster pickup</p>
                </div>
            </div>
        </div>

        <!-- Quick Navigation -->
        <div class="store-navigation">
            <h3>Quick Jump to Categories:</h3>
            <div class="nav-links">
                <?php foreach (array_keys($store_categories) as $category): ?>
                <a href="#<?php echo strtolower(str_replace(' ', '-', $category)); ?>" class="nav-link">
                    <?php echo $category; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- Directions Modal -->
<div class="modal" id="directionsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Get Directions</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <h4 id="modalStoreName"></h4>
            <p id="modalStoreAddress"></p>
            <div class="direction-options">
                <a href="#" class="direction-btn" id="openGoogleMaps">
                    <i class="fab fa-google"></i> Google Maps
                </a>
                <a href="#" class="direction-btn" id="openWaze">
                    <i class="fab fa-waze"></i> Waze
                </a>
                <button class="direction-btn" id="copyAddress">
                    <i class="fas fa-copy"></i> Copy Address
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<style>
:root {
    --primary-color: #b3261e;
    --primary-dark: #8f261a;
    --text-main: #2d3436;
    --text-light: #636e72;
    --bg-light: #f8f9fa;
    --card-radius: 16px;
    --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    --shadow-sm: 0 4px 6px rgba(0,0,0,0.05);
    --shadow-md: 0 10px 20px rgba(0,0,0,0.08);
    --shadow-hover: 0 15px 35px rgba(0,0,0,0.12);
}

/* Page Header */
.page-header {
    background: linear-gradient(135deg, rgba(0,0,0,0.85), rgba(0,0,0,0.7)), url('images/stores-bg.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    color: white;
    text-align: center;
    padding: 160px 20px 100px;
    position: relative;
    margin-bottom: -50px;
    z-index: 1;
}

.page-header h1 {
    font-size: 3.5rem;
    font-weight: 800;
    margin-bottom: 15px;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.page-header p {
    font-size: 1.2rem;
    opacity: 0.9;
    max-width: 800px;
    margin: 0 auto;
    font-weight: 300;
}

/* Main Content */
.stores-content {
    padding: 100px 0 80px;
    background-color: var(--bg-light);
    position: relative;
    z-index: 2;
}

/* Search Bar */
.store-search {
    max-width: 700px;
    margin: 0 auto 40px;
    display: flex;
    box-shadow: var(--shadow-md);
    border-radius: 50px;
}

.store-search input {
    flex: 1;
    padding: 15px 25px;
    border: 2px solid transparent;
    border-radius: 50px 0 0 50px;
    font-size: 1rem;
    transition: var(--transition);
}

.store-search input:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(179, 38, 30, 0.1);
}

.store-search button {
    background-color: var(--primary-color);
    color: white;
    border: none;
    padding: 0 30px;
    border-radius: 0 50px 50px 0;
    cursor: pointer;
    font-size: 1.2rem;
    transition: var(--transition);
}

.store-search button:hover {
    background-color: var(--primary-dark);
}

/* Store Count & Notice */
.store-count { text-align: center; margin-bottom: 20px; }
.store-count p { display: inline-flex; align-items: center; gap: 10px; background-color: white; padding: 12px 25px; border-radius: 30px; font-weight: 600; box-shadow: var(--shadow-sm); }
.store-count i { color: var(--primary-color); }

.nearest-store-notice {
    text-align: center;
    padding: 15px;
    background: #fff3cd;
    color: #856404;
    border-radius: 8px;
    margin: 0 auto 30px;
    max-width: 700px;
    font-weight: 500;
}

/* Store Category & Grid */
.store-category { margin-bottom: 60px; }
.category-title {
    font-size: 2.2rem;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 3px solid var(--primary-color);
    color: var(--text-main);
    font-weight: 700;
}

.stores-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
}

/* Store Card */
.store-card {
    background-color: white;
    border-radius: var(--card-radius);
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    border: 1px solid #eee;
}

.store-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-hover);
}

.store-card.nearest-selected {
    border: 2px solid var(--primary-color);
    box-shadow: 0 0 0 5px rgba(179, 38, 30, 0.1);
}

.store-header {
    padding: 20px 25px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.store-header h3 { font-size: 1.3rem; margin: 0; color: var(--text-main); }
.delivery-badge { background-color: #e8f5e9; color: #2e7d32; padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }

.store-info { padding: 25px; }
.info-item { display: flex; gap: 15px; margin-bottom: 15px; align-items: flex-start; }
.info-item i { color: var(--primary-color); font-size: 1.1rem; margin-top: 3px; width: 20px; text-align: center; }
.info-item p { margin: 0; line-height: 1.5; color: var(--text-light); }

.store-actions {
    padding: 0 25px 25px;
    display: flex;
    gap: 10px;
}

.btn {
    flex: 1;
    padding: 12px;
    font-size: 0.95rem;
    border-radius: 50px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    border: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    box-shadow: 0 4px 15px rgba(179, 38, 30, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(179, 38, 30, 0.4);
}

.btn-outline {
    background: transparent;
    border: 2px solid #e0e0e0;
    color: var(--text-main);
}

.btn-outline:hover {
    background: #f8f9fa;
    border-color: var(--primary-color);
    color: var(--primary-color);
}

/* Delivery Info Box */
.delivery-info-box {
    background: white;
    border-radius: var(--card-radius);
    padding: 40px;
    margin: 80px 0;
    box-shadow: var(--shadow-md);
}

.delivery-info-box h3 {
    text-align: center;
    margin-bottom: 30px;
    color: var(--text-main);
}

.delivery-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
}

.delivery-item {
    text-align: center;
    padding: 20px;
    border: 1px solid #eee;
    border-radius: 12px;
}

.delivery-item h4 { color: var(--primary-color); margin-bottom: 10px; }
.delivery-item p { margin: 0 0 10px; color: var(--text-light); }
.delivery-time { font-size: 0.9rem; color: #999; }

/* Quick Navigation */
.store-navigation {
    text-align: center;
}

.store-navigation h3 { margin-bottom: 20px; color: var(--text-main); }
.nav-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
.nav-link {
    padding: 8px 16px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: var(--transition);
    text-decoration: none;
    color: var(--text-light);
}
.nav-link:hover {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}

.highlight { background-color: #fff9c4; font-weight: bold; }

@media (max-width: 768px) {
    .page-header h1 { font-size: 2.2rem; }
    .stores-grid { grid-template-columns: 1fr; }
    .store-search { flex-direction: column; border-radius: 12px; }
    .store-search input { border-radius: 12px 12px 0 0; border-right: 2px solid transparent; }
    .store-search button { border-radius: 0 0 12px 12px; }
}

/* Modern Food Locations Refresh */
:root {
    --loc-red: #b3261e;
    --loc-orange: #ef6b2e;
    --loc-cream: #fff8ef;
    --loc-ink: #2a211d;
    --loc-muted: #7d6f65;
    --loc-border: #efddcc;
}

body {
    background:
        radial-gradient(circle at 0% 0%, rgba(239, 107, 46, 0.12), transparent 34%),
        radial-gradient(circle at 100% 12%, rgba(179, 38, 30, 0.1), transparent 32%),
        var(--loc-cream);
}

.page-header {
    margin-bottom: 0;
    padding: 132px 20px 88px;
    background:
        linear-gradient(130deg, rgba(16, 10, 8, 0.86), rgba(43, 20, 13, 0.75)),
        url('images/stores-bg.jpg') center/cover no-repeat;
}

.page-header h1 {
    letter-spacing: -0.03em;
}

.page-header p {
    color: #f7e6d8;
}

.stores-content {
    padding-top: 44px;
    background: linear-gradient(180deg, #fffaf4 0%, #fff 100%);
}

.store-search {
    border: 1px solid var(--loc-border);
    border-radius: 14px;
    box-shadow: 0 14px 28px rgba(74, 32, 20, 0.1);
    overflow: hidden;
}

.store-search input {
    border: none;
    background: #fff;
}

.store-search button {
    background: linear-gradient(135deg, var(--loc-red), var(--loc-orange));
}

.store-count p,
.category-title,
.delivery-info-box h3,
.store-navigation h3 {
    color: var(--loc-ink);
}

.store-category {
    margin-bottom: 36px;
}

.store-card {
    border: 1px solid var(--loc-border);
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 14px 30px rgba(74, 32, 20, 0.1);
    transition: transform 0.24s ease, box-shadow 0.24s ease;
}

.store-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 38px rgba(74, 32, 20, 0.16);
}

.store-header h3 {
    color: var(--loc-ink);
}

.delivery-badge {
    background: #ffe9d5;
    color: #8e2f20;
}

.info-item p,
.delivery-item p {
    color: var(--loc-muted);
}

.store-actions .btn-primary,
.store-actions .btn-outline,
.direction-btn {
    border-radius: 10px;
}

.store-actions .btn-primary,
.direction-btn {
    background: linear-gradient(135deg, var(--loc-red), var(--loc-orange));
    border: none;
    color: #fff;
}

.store-actions .btn-outline {
    border: 1px solid #e8cfbc;
    color: #8d301f;
    background: #fff6ec;
}

.delivery-info-box,
.store-navigation {
    border: 1px solid var(--loc-border);
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 14px 30px rgba(74, 32, 20, 0.09);
}

.delivery-item {
    border: 1px solid #efdecd;
    background: #fffaf5;
}

.nav-link {
    border: 1px solid #e8cebb;
    border-radius: 999px;
    color: #7f3a29;
}

.nav-link:hover {
    background: linear-gradient(135deg, var(--loc-red), var(--loc-orange));
    color: #fff;
    border-color: transparent;
}

.modal-content {
    border: 1px solid var(--loc-border);
    border-radius: 18px;
    box-shadow: 0 20px 40px rgba(74, 32, 20, 0.2);
}

@media (max-width: 768px) {
    .page-header {
        padding-top: 108px;
        padding-bottom: 64px;
    }
}

/* Landing Rhythm Sync */
:root {
    --loc-rhythm-xl: 36px;
    --loc-rhythm-lg: 28px;
    --loc-rhythm-md: 20px;
    --loc-rhythm-sm: 14px;
    --loc-card-radius: 24px;
    --loc-soft-radius: 18px;
}

.page-header h1 {
    font-size: clamp(2.3rem, 4.2vw, 3.5rem);
    line-height: 1.03;
    letter-spacing: -0.034em;
}

.page-header p {
    font-size: 1.02rem;
    max-width: 760px;
    line-height: 1.72;
}

.stores-content {
    padding-top: var(--loc-rhythm-lg);
    padding-bottom: 64px;
}

.store-search {
    margin-bottom: var(--loc-rhythm-lg);
    border-radius: var(--loc-soft-radius);
}

.store-search input,
.store-search button {
    min-height: 48px;
}

.store-count {
    margin-bottom: 18px;
}

.store-category {
    margin-bottom: var(--loc-rhythm-lg);
}

.category-title {
    margin-bottom: var(--loc-rhythm-md);
    font-size: clamp(1.8rem, 2.4vw, 2.5rem);
    border-bottom-width: 2px;
}

.stores-grid {
    gap: 22px;
}

.store-card {
    border-radius: var(--loc-card-radius);
}

.store-header {
    padding: 18px 20px;
}

.store-header h3 {
    font-size: 1.18rem;
    line-height: 1.3;
}

.store-info {
    padding: 20px;
}

.store-actions {
    padding: 0 20px 20px;
}

.btn {
    min-height: 46px;
    border-radius: 12px;
}

.delivery-info-box,
.store-navigation {
    border-radius: var(--loc-card-radius);
}

.delivery-info-box {
    padding: 30px;
    margin: 52px 0;
}

.store-navigation {
    padding: 24px;
}

.nav-link {
    min-height: 40px;
    display: inline-flex;
    align-items: center;
}

@media (max-width: 768px) {
    .stores-content {
        padding-top: 22px;
    }

    .stores-grid {
        gap: 16px;
    }

    .store-card,
    .delivery-info-box,
    .store-navigation {
        border-radius: 20px;
    }

    .store-actions {
        flex-direction: column;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const storeSearch = document.getElementById('storeSearch');
    const searchStoreBtn = document.getElementById('searchStoreBtn');
    const storeCards = document.querySelectorAll('.store-card');
    const totalStores = document.getElementById('totalStores');
    const nearestStoreNotice = document.getElementById('nearestStoreNotice');
    
    function searchStores() {
        const searchTerm = storeSearch.value.toLowerCase().trim();
        let visibleCount = 0;
        
        storeCards.forEach(card => {
            const storeName = card.querySelector('h3').textContent.toLowerCase();
            const storeAddress = card.querySelector('.store-info p').textContent.toLowerCase();
            const storeCategory = card.closest('.store-category').querySelector('.category-title').textContent.toLowerCase();
            
            const matches = searchTerm === '' || 
                           storeName.includes(searchTerm) || 
                           storeAddress.includes(searchTerm) ||
                           storeCategory.includes(searchTerm);
            
            if (matches) {
                card.style.display = 'block';
                visibleCount++;
                
                // Highlight matching text
                if (searchTerm !== '') {
                    highlightText(card, searchTerm);
                } else {
                    removeHighlight(card);
                }
            } else {
                card.style.display = 'none';
            }
        });
        
        totalStores.textContent = visibleCount;
        
        // Show/hide categories based on visible stores
        document.querySelectorAll('.store-category').forEach(category => {
            const visibleStores = category.querySelectorAll('.store-card[style="display: block"]').length;
            if (visibleStores === 0) {
                category.style.display = 'none';
            } else {
                category.style.display = 'block';
            }
        });
    }
    
    function highlightText(card, searchTerm) {
        const elements = card.querySelectorAll('h3, .store-info p');
        elements.forEach(element => {
            const text = element.textContent;
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            const highlighted = text.replace(regex, '<span class="highlight">$1</span>');
            element.innerHTML = highlighted;
        });
    }
    
    function removeHighlight(card) {
        const highlights = card.querySelectorAll('.highlight');
        highlights.forEach(highlight => {
            const parent = highlight.parentNode;
            parent.replaceChild(document.createTextNode(highlight.textContent), highlight);
            parent.normalize();
        });
    }
    
    if (searchStoreBtn) {
        searchStoreBtn.addEventListener('click', searchStores);
    }
    
    if (storeSearch) {
        storeSearch.addEventListener('input', searchStores);
        storeSearch.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchStores();
            }
        });
    }

    function clearNearestSelection() {
        storeCards.forEach(card => card.classList.remove('nearest-selected'));
    }

    function applyNearestStoreFromQuery() {
        const params = new URLSearchParams(window.location.search);
        const nearest = (params.get('nearest') || '').trim().toLowerCase();
        if (!nearest) return;

        clearNearestSelection();

        let targetCard = null;
        storeCards.forEach(card => {
            const name = (card.getAttribute('data-store-name') || '').toLowerCase();
            if (!targetCard && (name.includes(nearest) || nearest.includes(name))) {
                targetCard = card;
            }
        });

        if (!targetCard) {
            return;
        }

        // Reset any previous search filtering
        storeCards.forEach(card => {
            card.style.display = 'block';
        });
        document.querySelectorAll('.store-category').forEach(category => {
            category.style.display = 'block';
        });

        targetCard.classList.add('nearest-selected');

        const nearestName = targetCard.getAttribute('data-store-name') || 'Nearest Branch';
        if (nearestStoreNotice) {
            nearestStoreNotice.style.display = 'block';
            nearestStoreNotice.innerHTML = `<i class="fas fa-location-arrow"></i> Showing your nearest branch: <strong>${nearestName}</strong>`;
        }

        setTimeout(() => {
            targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 200);
    }

    applyNearestStoreFromQuery();
    
    // Directions functionality
    const directionsModal = document.getElementById('directionsModal');
    const modalClose = document.querySelector('.modal-close');
    
    document.querySelectorAll('.get-directions-btn').forEach(button => {
        button.addEventListener('click', function() {
            const address = this.getAttribute('data-address');
            const name = this.getAttribute('data-name');
            
            // Set modal content
            document.getElementById('modalStoreName').textContent = name;
            document.getElementById('modalStoreAddress').textContent = address;
            
            // Set up Google Maps link
            const googleMapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
            document.getElementById('openGoogleMaps').href = googleMapsUrl;
            
            // Set up Waze link
            const wazeUrl = `https://waze.com/ul?q=${encodeURIComponent(address)}`;
            document.getElementById('openWaze').href = wazeUrl;
            
            // Set up copy address
            document.getElementById('copyAddress').onclick = function() {
                navigator.clipboard.writeText(address)
                    .then(() => {
                        const originalText = this.innerHTML;
                        this.innerHTML = '<i class="fas fa-check"></i> Copied!';
                        setTimeout(() => {
                            this.innerHTML = originalText;
                        }, 2000);
                    });
            };
            
            // Show modal
            directionsModal.style.display = 'block';
        });
    });
    
    // Close modal
    if (modalClose) {
        modalClose.addEventListener('click', function() {
            directionsModal.style.display = 'none';
        });
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target === directionsModal) {
            directionsModal.style.display = 'none';
        }
    });
    
    // Call store functionality
    document.querySelectorAll('.call-store-btn').forEach(button => {
        button.addEventListener('click', function() {
            const phone = this.getAttribute('data-phone');
            if (confirm(`Call ${phone}?`)) {
                window.location.href = `tel:${phone}`;
            }
        });
    });
    
    // Smooth scrolling for navigation links
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                window.scrollTo({
                    top: targetElement.offsetTop - 80,
                    behavior: 'smooth'
                });
            }
        });
    });
});
</script>
