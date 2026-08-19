<?php
/**
 * ONYX Watch Store - Database Setup & Seeder Script
 * Can be run from CLI or Web Browser
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'onyx_db';

$messages = [];
$success = true;

try {
    // 1. Connect to MySQL server without DB
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $messages[] = "✓ Connected to MySQL server successfully.";

    // 2. Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");
    $messages[] = "✓ Database `$dbname` selected/created.";

    // 3. Read and execute schema
    $schema_file = __DIR__ . '/database/schema.sql';
    if (!file_exists($schema_file)) {
        throw new Exception("Schema file not found at: $schema_file");
    }

    $sql = file_get_contents($schema_file);
    // Remove USE statement to avoid issues
    $pdo->exec($sql);
    $messages[] = "✓ Database tables (users, categories, products, cart, orders, order_items) initialized.";

    // 4. Create image asset directories
    $img_dirs = [
        __DIR__ . '/assets/images/products',
        __DIR__ . '/assets/images/banners',
        __DIR__ . '/assets/images/logo'
    ];
    foreach ($img_dirs as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
    }
    $messages[] = "✓ Image asset directories verified.";

    // 5. Seed Users
    $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $cust_pass = password_hash('customer123', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, password, phone, address, city, state, pincode, role)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password = VALUES(password), role = VALUES(role)
    ");

    $stmt->execute([
        'ONYX Master Admin',
        'admin@onyx.com',
        $admin_pass,
        '+91 98765 43210',
        '101 Luxury Avenue, Diamond District',
        'Mumbai',
        'Maharashtra',
        '400001',
        'admin'
    ]);

    $stmt->execute([
        'Alexander Wright',
        'customer@onyx.com',
        $cust_pass,
        '+91 91234 56789',
        '45 Royal Heights, Horizon Boulevard',
        'Bengaluru',
        'Karnataka',
        '560001',
        'customer'
    ]);
    $messages[] = "✓ Default users seeded (Admin: admin@onyx.com / admin123 | Customer: customer@onyx.com / customer123).";

    // 6. Seed Categories
    $categories = [
        [
            'id' => 1,
            'name' => "Men's Watches",
            'slug' => 'mens-watches',
            'description' => 'Precision chronographs, robust automatic divers, and timeless dress watches crafted for the modern gentleman.',
            'image' => 'cat_men.svg',
            'display_order' => 1
        ],
        [
            'id' => 2,
            'name' => "Women's Watches",
            'slug' => 'womens-watches',
            'description' => 'Exquisite rose gold mesh, diamond accents, and sleek mother-of-pearl dials designed for effortless elegance.',
            'image' => 'cat_women.svg',
            'display_order' => 2
        ],
        [
            'id' => 3,
            'name' => 'Smartwatches',
            'slug' => 'smartwatches',
            'description' => 'High-definition AMOLED touchscreens with advanced biometrics, GPS tracking, and premium titanium builds.',
            'image' => 'cat_smart.svg',
            'display_order' => 3
        ],
        [
            'id' => 4,
            'name' => 'Luxury / Limited Edition',
            'slug' => 'luxury-edition',
            'description' => 'Masterpiece open-heart tourbillons, hand-crafted Damascus steel, and meteorite dial chronometers.',
            'image' => 'cat_luxury.svg',
            'display_order' => 4
        ]
    ];

    $cat_stmt = $pdo->prepare("
        INSERT INTO categories (id, name, slug, description, image, display_order)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), image = VALUES(image), display_order = VALUES(display_order)
    ");
    foreach ($categories as $cat) {
        $cat_stmt->execute([$cat['id'], $cat['name'], $cat['slug'], $cat['description'], $cat['image'], $cat['display_order']]);
    }
    $messages[] = "✓ 4 Product Categories seeded.";

    // 7. Seed 20 Products (5 per category)
    $products = [
        // Category 1: Men's Watches
        [
            'id' => 1,
            'category_id' => 1,
            'name' => 'Onyx Chrono Stealth Black',
            'slug' => 'onyx-chrono-stealth-black',
            'description' => 'The Chrono Stealth Black is a powerhouse of tactical sophistication. Encased in matte DLC-coated 316L stainless steel with a high-contrast tri-compax chronograph dial, tachymeter bezel, and luminous sword hands. Powered by an ultra-precise Japanese Mecha-Quartz movement that delivers mechanical sweep with quartz reliability.',
            'price' => 14995.00,
            'original_price' => 18995.00,
            'stock' => 15,
            'image' => 'watch_m1.svg',
            'movement' => 'Japanese Mecha-Quartz Chronograph',
            'case_material' => '316L Stainless Steel with Matte Black DLC',
            'case_diameter' => '42mm',
            'water_resistance' => '10 ATM (100m / 330ft)',
            'strap_material' => 'Black Perforated Italian Racing Leather',
            'glass_type' => 'Anti-Reflective Sapphire Crystal',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 1,
            'is_bestseller' => 1,
            'rating' => 4.9,
            'review_count' => 48
        ],
        [
            'id' => 2,
            'category_id' => 1,
            'name' => 'Onyx Royal Grandeur Gold',
            'slug' => 'onyx-royal-grandeur-gold',
            'description' => 'A statement of regal elegance. Featuring an 18K yellow gold PVD case, champagne sunburst dial, applied Roman numeral hour markers, and a date display at 3 o\'clock. Designed for black-tie galas and executive boardrooms.',
            'price' => 22499.00,
            'original_price' => 26999.00,
            'stock' => 10,
            'image' => 'watch_m2.svg',
            'movement' => 'Swiss Calibre Quartz 3-Hand',
            'case_material' => '18K Yellow Gold PVD Stainless Steel',
            'case_diameter' => '40mm',
            'water_resistance' => '5 ATM (50m / 165ft)',
            'strap_material' => 'Dark Havana Croco-Embossed Leather',
            'glass_type' => 'Domed Sapphire Crystal',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 1,
            'is_bestseller' => 0,
            'rating' => 4.8,
            'review_count' => 32
        ],
        [
            'id' => 3,
            'category_id' => 1,
            'name' => 'Onyx Aeronaut Aviator Blue',
            'slug' => 'onyx-aeronaut-aviator-blue',
            'description' => 'Inspired by vintage aviation cockpit instrumentation. Boasting a deep midnight blue sunray dial with bold Super-LumiNova BGW9 indices, an oversized pilot crown for easy grip, and dual-time GMT function.',
            'price' => 12499.00,
            'original_price' => 15499.00,
            'stock' => 20,
            'image' => 'watch_m3.svg',
            'movement' => 'Precision Dual-Time GMT Quartz',
            'case_material' => 'Brushed 316L Marine Stainless Steel',
            'case_diameter' => '43mm',
            'water_resistance' => '10 ATM (100m / 330ft)',
            'strap_material' => 'Distressed Tan Saddle Leather with Contrast Stitching',
            'glass_type' => 'Scratch-Resistant Sapphire Glass',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 0,
            'is_bestseller' => 1,
            'rating' => 4.7,
            'review_count' => 27
        ],
        [
            'id' => 4,
            'category_id' => 1,
            'name' => 'Onyx Vanguard Diver Automatic',
            'slug' => 'onyx-vanguard-diver-automatic',
            'description' => 'Engineered for marine exploration. The Vanguard Diver features a 120-click unidirectional ceramic bezel, 200m depth rating, helium escape valve, and a self-winding automatic movement with 41-hour power reserve visible through the exhibition caseback.',
            'price' => 18990.00,
            'original_price' => 23500.00,
            'stock' => 8,
            'image' => 'watch_m4.svg',
            'movement' => 'NH35A Automatic Mechanical (24 Jewels)',
            'case_material' => '316L Solid Stainless Steel with Ceramic Bezel',
            'case_diameter' => '41.5mm',
            'water_resistance' => '20 ATM (200m Professional Diver)',
            'strap_material' => 'Solid Oyster-link Stainless Steel Bracelet',
            'glass_type' => 'Flat Sapphire Crystal with Cyclops Date Magnifier',
            'warranty' => '3 Years International Warranty',
            'is_featured' => 1,
            'is_bestseller' => 1,
            'rating' => 4.9,
            'review_count' => 54
        ],
        [
            'id' => 5,
            'category_id' => 1,
            'name' => 'Onyx Heritage Minimalist Silver',
            'slug' => 'onyx-heritage-minimalist-silver',
            'description' => 'Simplicity elevated to high art. Featuring an ultra-slim 6.8mm profile, clean silver dial with polished baton markers, and a quick-release mesh bracelet. A modern wardrobe essential.',
            'price' => 8999.00,
            'original_price' => 10999.00,
            'stock' => 25,
            'image' => 'watch_m5.svg',
            'movement' => 'Ultra-Slim Slimline Quartz',
            'case_material' => 'Polished 316L Stainless Steel',
            'case_diameter' => '39mm',
            'water_resistance' => '3 ATM (30m Splash Resistant)',
            'strap_material' => 'Stainless Steel Milanese Mesh',
            'glass_type' => 'Hardened Mineral Crystal with Anti-Scratch Coating',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 0,
            'is_bestseller' => 0,
            'rating' => 4.6,
            'review_count' => 19
        ],

        // Category 2: Women's Watches
        [
            'id' => 6,
            'category_id' => 2,
            'name' => 'Onyx Celestia Rose Gold Mesh',
            'slug' => 'onyx-celestia-rose-gold-mesh',
            'description' => 'The Celestia Rose Gold Mesh is our most celebrated women\'s timepiece. Features a shimmering sunburst blush dial, faceted indices, and an ultra-fine woven rose gold mesh bracelet with self-adjusting sliding clasp.',
            'price' => 11999.00,
            'original_price' => 14999.00,
            'stock' => 18,
            'image' => 'Woman_watch1.jpeg',
            'movement' => 'Japanese Precision 2-Hand Quartz',
            'case_material' => 'Rose Gold Ion-Plated Stainless Steel',
            'case_diameter' => '34mm',
            'water_resistance' => '5 ATM (50m / 165ft)',
            'strap_material' => 'Rose Gold Magnetic / Sliding Mesh Bracelet',
            'glass_type' => 'Scratch-Proof Sapphire Glass',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 1,
            'is_bestseller' => 1,
            'rating' => 4.9,
            'review_count' => 62
        ],
        [
            'id' => 7,
            'category_id' => 2,
            'name' => 'Onyx Bella Diamond Mother of Pearl',
            'slug' => 'onyx-bella-diamond-mother-of-pearl',
            'description' => 'A timeless luxury timepiece featuring a genuine iridescent mother-of-pearl dial hand-set with 12 brilliant CZ crystal hour markers. Completed with a dual-finish two-tone jubilee bracelet.',
            'price' => 16499.00,
            'original_price' => 19999.00,
            'stock' => 12,
            'image' => 'watch_w2.svg',
            'movement' => 'Swiss-Parts Quartz Calibre',
            'case_material' => 'Two-Tone Stainless Steel & Gold Accents',
            'case_diameter' => '32mm',
            'water_resistance' => '5 ATM (50m / 165ft)',
            'strap_material' => 'Two-Tone 5-Link Stainless Steel Jubilee',
            'glass_type' => 'Curved Sapphire Crystal',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 1,
            'is_bestseller' => 0,
            'rating' => 4.8,
            'review_count' => 38
        ],
        [
            'id' => 8,
            'category_id' => 2,
            'name' => 'Onyx Petite Chic Champagne',
            'slug' => 'onyx-petite-chic-champagne',
            'description' => 'Delicate 28mm cocktail watch designed for petite wrists. Boasting a rich champagne sunray dial, minimalist hands, and a supple taupe nude Italian calfskin leather band with quick-release spring bars.',
            'price' => 9499.00,
            'original_price' => 11999.00,
            'stock' => 14,
            'image' => 'watch_w3.svg',
            'movement' => 'Miyota Precision Quartz',
            'case_material' => 'Yellow Gold Plated Alloy & Steel Back',
            'case_diameter' => '28mm',
            'water_resistance' => '3 ATM (30m)',
            'strap_material' => 'Nude Taupe Italian Calfskin Leather',
            'glass_type' => 'Hardened Mineral Crystal',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 0,
            'is_bestseller' => 1,
            'rating' => 4.7,
            'review_count' => 24
        ],
        [
            'id' => 9,
            'category_id' => 2,
            'name' => 'Onyx Eclipse Ceramic Black',
            'slug' => 'onyx-eclipse-ceramic-black',
            'description' => 'High-tech luxury at its finest. Constructed from mirror-polished scratch-resistant high-tech black ceramic with rose gold trim, diamond-cut hands, and a deployment butterfly clasp.',
            'price' => 13999.00,
            'original_price' => 17499.00,
            'stock' => 9,
            'image' => 'watch_w4.svg',
            'movement' => 'Swiss Ronda Quartz Movement',
            'case_material' => 'High-Tech Scratch-Resistant Ceramic & Rose Gold',
            'case_diameter' => '36mm',
            'water_resistance' => '5 ATM (50m / 165ft)',
            'strap_material' => 'Seamless Ceramic Link Bracelet with Hidden Butterfly Clasp',
            'glass_type' => 'Anti-Reflective Sapphire Crystal',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 0,
            'is_bestseller' => 0,
            'rating' => 4.8,
            'review_count' => 19
        ],
        [
            'id' => 10,
            'category_id' => 2,
            'name' => 'Onyx Solstice Sunray Silver',
            'slug' => 'onyx-solstice-sunray-silver',
            'description' => 'A dazzling contemporary design featuring a guilloché radial silver dial, fluted bezel, and luminous hour markers. Water resistant to 50m for versatile daily luxury wear.',
            'price' => 10499.00,
            'original_price' => 12999.00,
            'stock' => 16,
            'image' => 'watch_w5.svg',
            'movement' => 'Japanese Quartz 3-Hand with Date',
            'case_material' => '316L Polished Stainless Steel with Fluted Bezel',
            'case_diameter' => '31mm',
            'water_resistance' => '5 ATM (50m / 165ft)',
            'strap_material' => 'Brushed & Polished Stainless Steel President Bracelet',
            'glass_type' => 'Sapphire Crystal',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 0,
            'is_bestseller' => 0,
            'rating' => 4.6,
            'review_count' => 15
        ],

        // Category 3: Smartwatches
        [
            'id' => 11,
            'category_id' => 3,
            'name' => 'Onyx Apex Connected Pro AMOLED',
            'slug' => 'onyx-apex-connected-pro-amoled',
            'description' => 'The pinnacle of luxury smart wearables. Equipped with an ultra-bright 1.43-inch Always-On Retina AMOLED display (466x466 res), Grade-5 titanium chassis, dual-band GPS, 14-day battery life, and Bluetooth HD calls.',
            'price' => 19999.00,
            'original_price' => 24999.00,
            'stock' => 22,
            'image' => 'watch_s1.svg',
            'movement' => 'Onyx Dual-Core Smart SoC + Optical Bio-Sensor',
            'case_material' => 'Aerospace Grade-5 Titanium & Ceramic Back',
            'case_diameter' => '46mm',
            'water_resistance' => '5 ATM + IP68 Water & Dust Resistant',
            'strap_material' => 'Interchangeable Premium Fluoroelastomer & Leather Band',
            'glass_type' => 'Sapphire Glass Touch Display with Oleophobic Coating',
            'warranty' => '1 Year Official Warranty + 1 Year Extended',
            'is_featured' => 1,
            'is_bestseller' => 1,
            'rating' => 4.9,
            'review_count' => 84
        ],
        [
            'id' => 12,
            'category_id' => 3,
            'name' => 'Onyx Pulse Active Titanium Edition',
            'slug' => 'onyx-pulse-active-titanium-edition',
            'description' => 'Engineered for athletes and modern pioneers. Features advanced SpO2 blood oxygen tracking, 120+ sport modes, VO2 Max estimation, heart rate variability monitoring, and wireless rapid fast-charging.',
            'price' => 14999.00,
            'original_price' => 18999.00,
            'stock' => 17,
            'image' => 'watch_s2.svg',
            'movement' => 'Ultra-Efficient BLE 5.3 Micro-Engine',
            'case_material' => 'Brushed Titanium Alloy Case with DLC Coating',
            'case_diameter' => '44mm',
            'water_resistance' => '5 ATM (50m Swimproof)',
            'strap_material' => 'Breathable Textured Silicone Sport Band',
            'glass_type' => 'Corning Gorilla Glass DX+',
            'warranty' => '1 Year Official Warranty',
            'is_featured' => 1,
            'is_bestseller' => 0,
            'rating' => 4.7,
            'review_count' => 41
        ],
        [
            'id' => 13,
            'category_id' => 3,
            'name' => 'Onyx Horizon GPS Multisport Watch',
            'slug' => 'onyx-horizon-gps-multisport-watch',
            'description' => 'Rugged expedition smartwatch built to MIL-STD-810H standards. Features standalone multi-GNSS satellite mapping, barometric altimeter, digital compass, and solar power assist for up to 30 days of adventure.',
            'price' => 24999.00,
            'original_price' => 29999.00,
            'stock' => 11,
            'image' => 'watch_s3.svg',
            'movement' => 'Multi-GNSS Solar-Assist Engine',
            'case_material' => 'Fiber-Reinforced Polymer with DLC Steel Bezel',
            'case_diameter' => '47mm',
            'water_resistance' => '10 ATM (100m Expedition Grade)',
            'strap_material' => 'Tactical Quick-Fit Woven Nylon Strap',
            'glass_type' => 'Power Sapphire Solar Charging Glass',
            'warranty' => '2 Years Global Adventure Warranty',
            'is_featured' => 0,
            'is_bestseller' => 1,
            'rating' => 4.8,
            'review_count' => 36
        ],
        [
            'id' => 14,
            'category_id' => 3,
            'name' => 'Onyx Aura Velvet Smart Fit',
            'slug' => 'onyx-aura-velvet-smart-fit',
            'description' => 'An ultra-slim, lightweight smartwatch designed for wellness and everyday chic elegance. Features 24/7 stress tracking, sleep stage analysis, menstrual cycle forecasting, and customizable designer watch faces.',
            'price' => 11499.00,
            'original_price' => 13999.00,
            'stock' => 20,
            'image' => 'watch_s4.svg',
            'movement' => 'Onyx BioTracker 4.0 Micro-processor',
            'case_material' => 'Curved Aluminum Alloy with Gold PVD Finish',
            'case_diameter' => '39mm (Ultra-light 28g)',
            'water_resistance' => '3 ATM (Splash & Rain Resistant)',
            'strap_material' => 'Soft Pastel Velvet-Finish Hypoallergenic Silicone',
            'glass_type' => '3D Curved AMOLED Glass',
            'warranty' => '1 Year Official Warranty',
            'is_featured' => 0,
            'is_bestseller' => 0,
            'rating' => 4.6,
            'review_count' => 29
        ],
        [
            'id' => 15,
            'category_id' => 3,
            'name' => 'Onyx Vector Hybrid Chrono Smart',
            'slug' => 'onyx-vector-hybrid-chrono-smart',
            'description' => 'The perfect synthesis of mechanical heritage and smart utility. Real physical ticking hands over a hidden e-ink sub-display that reveals your steps, heart rate, and app notifications on demand.',
            'price' => 17499.00,
            'original_price' => 21999.00,
            'stock' => 14,
            'image' => 'watch_s5.svg',
            'movement' => 'Hybrid Mechanical Stepper + E-Paper Micro-Module',
            'case_material' => 'Brushed Gunmetal 316L Stainless Steel',
            'case_diameter' => '42mm',
            'water_resistance' => '5 ATM (50m)',
            'strap_material' => 'Full-Grain Chestnut Leather with Quick-Release',
            'glass_type' => 'Sapphire Crystal',
            'warranty' => '2 Years International Warranty',
            'is_featured' => 0,
            'is_bestseller' => 0,
            'rating' => 4.7,
            'review_count' => 22
        ],

        // Category 4: Luxury / Limited Edition
        [
            'id' => 16,
            'category_id' => 4,
            'name' => 'Onyx Tourbillon Imperial Reserve',
            'slug' => 'onyx-tourbillon-imperial-reserve',
            'description' => 'A collector\'s dream limited to 100 individually numbered pieces worldwide. Showcases a flying 60-second tourbillon cage at 6 o\'clock, hand-skeletonized bridges, 72-hour twin-barrel power reserve, and an exhibition sapphire caseback.',
            'price' => 89999.00,
            'original_price' => 110000.00,
            'stock' => 4,
            'image' => 'watch_l1.svg',
            'movement' => 'In-House Hand-Wound Flying Tourbillon (28,800 vph)',
            'case_material' => 'Solid 18K Rose Gold & Platinum Trim',
            'case_diameter' => '43mm',
            'water_resistance' => '3 ATM (Collector Grade 30m)',
            'strap_material' => 'Hand-Stitched Louisiana Alligator Leather with Gold Deployant',
            'glass_type' => 'Dual Double-Domed Sapphire Crystal with AR Coating',
            'warranty' => '5 Years Master Horology Warranty & Free Servicing',
            'is_featured' => 1,
            'is_bestseller' => 1,
            'rating' => 5.0,
            'review_count' => 18
        ],
        [
            'id' => 17,
            'category_id' => 4,
            'name' => 'Onyx Sovereign Platinum Skeleton',
            'slug' => 'onyx-sovereign-platinum-skeleton',
            'description' => 'Pure horological artistry. Completely openworked dial revealing the intricate dance of hand-beveled gear trains, blued screws, and self-winding micro-rotor encased in 950 Platinum.',
            'price' => 64999.00,
            'original_price' => 78000.00,
            'stock' => 5,
            'image' => 'watch_l2.svg',
            'movement' => 'Swiss Automatic Skeleton Calibre (28,800 vph)',
            'case_material' => '950 Solid Platinum & Hand-Polished Bevels',
            'case_diameter' => '41mm',
            'water_resistance' => '5 ATM (50m)',
            'strap_material' => 'Deep Navy Crocodile Leather with Platinum Buckle',
            'glass_type' => 'Scratch-Proof Glareproof Sapphire Glass Front & Back',
            'warranty' => '5 Years Master Horology Warranty',
            'is_featured' => 1,
            'is_bestseller' => 0,
            'rating' => 4.9,
            'review_count' => 14
        ],
        [
            'id' => 18,
            'category_id' => 4,
            'name' => 'Onyx Damascus Steel Chronometer',
            'slug' => 'onyx-damascus-steel-chronometer',
            'description' => 'Forged from 120 layers of folded Swedish Damascus steel, creating a 100% unique wavy woodgrain pattern on every single timepiece. Certified COSC Chronometer with extreme shock-absorption balance.',
            'price' => 49999.00,
            'original_price' => 59999.00,
            'stock' => 6,
            'image' => 'watch_l3.svg',
            'movement' => 'COSC Certified Automatic Chronometer (ETA 2824-2 Top Grade)',
            'case_material' => 'Hand-Forged 120-Layer Acid-Etched Damascus Steel',
            'case_diameter' => '42mm',
            'water_resistance' => '10 ATM (100m / 330ft)',
            'strap_material' => 'Handmade Swedish Saddle Leather with Steel Hardware',
            'glass_type' => 'Box-Domed Sapphire Crystal',
            'warranty' => '5 Years Master Horology Warranty',
            'is_featured' => 0,
            'is_bestseller' => 1,
            'rating' => 4.9,
            'review_count' => 21
        ],
        [
            'id' => 19,
            'category_id' => 4,
            'name' => 'Onyx Meteorite Dial Celestial',
            'slug' => 'onyx-meteorite-dial-celestial',
            'description' => 'A piece of the cosmos on your wrist. The dial is precision sliced from the authentic Muonionalusta iron meteorite, displaying unmistakable natural Widmanstätten crystalline cross-hatch structures.',
            'price' => 74999.00,
            'original_price' => 89000.00,
            'stock' => 3,
            'image' => 'watch_l4.svg',
            'movement' => 'Swiss Calibre Automatic Moonphase & Calendar',
            'case_material' => '18K White Gold PVD 316L Surgical Steel',
            'case_diameter' => '40.5mm',
            'water_resistance' => '5 ATM (50m)',
            'strap_material' => 'Midnight Matte Black Alligator Grain Calfskin',
            'glass_type' => 'Anti-Reflective Sapphire Crystal',
            'warranty' => '5 Years Master Horology Warranty',
            'is_featured' => 1,
            'is_bestseller' => 0,
            'rating' => 5.0,
            'review_count' => 12
        ],
        [
            'id' => 20,
            'category_id' => 4,
            'name' => 'Onyx Monaco Gold Heritage Tribute',
            'slug' => 'onyx-monaco-gold-heritage-tribute',
            'description' => 'An iconic square-case racing chronograph paying homage to 1970s Grand Prix motorsport heritage. Distinctive two-tone racing dial with dual square sub-dials and exhibition rotor shaped like an alloy wheel.',
            'price' => 54999.00,
            'original_price' => 64999.00,
            'stock' => 7,
            'image' => 'watch_l5.svg',
            'movement' => 'Column-Wheel Automatic Chronograph (28,800 vph)',
            'case_material' => 'Square 316L Stainless Steel with 18K Yellow Gold Bezel',
            'case_diameter' => '39mm x 39mm (Cushion Case)',
            'water_resistance' => '10 ATM (100m)',
            'strap_material' => 'Perforated Rally-Style Cognac Calfskin Leather',
            'glass_type' => 'Beveled Edge Sapphire Crystal',
            'warranty' => '3 Years International Warranty',
            'is_featured' => 0,
            'is_bestseller' => 0,
            'rating' => 4.8,
            'review_count' => 16
        ]
    ];

    $prod_stmt = $pdo->prepare("
        INSERT INTO products (
            id, category_id, name, slug, description, price, original_price, stock,
            image, movement, case_material, case_diameter, water_resistance,
            strap_material, glass_type, warranty, is_featured, is_bestseller, rating, review_count
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?
        ) ON DUPLICATE KEY UPDATE
            category_id = VALUES(category_id),
            name = VALUES(name),
            description = VALUES(description),
            price = VALUES(price),
            original_price = VALUES(original_price),
            stock = VALUES(stock),
            image = VALUES(image),
            movement = VALUES(movement),
            case_material = VALUES(case_material),
            case_diameter = VALUES(case_diameter),
            water_resistance = VALUES(water_resistance),
            strap_material = VALUES(strap_material),
            glass_type = VALUES(glass_type),
            warranty = VALUES(warranty),
            is_featured = VALUES(is_featured),
            is_bestseller = VALUES(is_bestseller),
            rating = VALUES(rating),
            review_count = VALUES(review_count)
    ");

    foreach ($products as $p) {
        $prod_stmt->execute([
            $p['id'], $p['category_id'], $p['name'], $p['slug'], $p['description'], $p['price'], $p['original_price'], $p['stock'],
            $p['image'], $p['movement'], $p['case_material'], $p['case_diameter'], $p['water_resistance'],
            $p['strap_material'], $p['glass_type'], $p['warranty'], $p['is_featured'], $p['is_bestseller'], $p['rating'], $p['review_count']
        ]);
    }
    $messages[] = "✓ 20 Premium Watch Products seeded (5 per Category).";

    // 8. Seed Sample Customer Orders for testing admin dashboard & order history
    $cust_id = 2; // Alexander Wright
    $check_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    if ($check_orders == 0) {
        // Order 1: Completed / Delivered
        $ord1_num = 'ONX-2026-7841';
        $pdo->prepare("
            INSERT INTO orders (user_id, order_number, total_amount, payment_method, payment_status, order_status, shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_pincode, created_at)
            VALUES (?, ?, 37494.00, 'card', 'paid', 'Delivered', 'Alexander Wright', 'customer@onyx.com', '+91 91234 56789', '45 Royal Heights, Horizon Boulevard', 'Bengaluru', 'Karnataka', '560001', DATE_SUB(NOW(), INTERVAL 5 DAY))
        ")->execute([$cust_id, $ord1_num]);
        $ord1_id = $pdo->lastInsertId();

        $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, product_image, price, quantity, subtotal)
            VALUES 
            (?, 1, 'Onyx Chrono Stealth Black', 'watch_m1.svg', 14995.00, 1, 14995.00),
            (?, 2, 'Onyx Royal Grandeur Gold', 'watch_m2.svg', 22499.00, 1, 22499.00)
        ")->execute([$ord1_id, $ord1_id]);

        // Order 2: Processing
        $ord2_num = 'ONX-2026-9214';
        $pdo->prepare("
            INSERT INTO orders (user_id, order_number, total_amount, payment_method, payment_status, order_status, shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_pincode, created_at)
            VALUES (?, ?, 19999.00, 'upi', 'paid', 'Processing', 'Alexander Wright', 'customer@onyx.com', '+91 91234 56789', '45 Royal Heights, Horizon Boulevard', 'Bengaluru', 'Karnataka', '560001', DATE_SUB(NOW(), INTERVAL 1 DAY))
        ")->execute([$cust_id, $ord2_num]);
        $ord2_id = $pdo->lastInsertId();

        $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, product_image, price, quantity, subtotal)
            VALUES (?, 11, 'Onyx Apex Connected Pro AMOLED', 'watch_s1.svg', 19999.00, 1, 19999.00)
        ")->execute([$ord2_id]);

        // Order 3: Pending COD
        $ord3_num = 'ONX-2026-1052';
        $pdo->prepare("
            INSERT INTO orders (user_id, order_number, total_amount, payment_method, payment_status, order_status, shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_pincode, created_at)
            VALUES (?, ?, 11999.00, 'cod', 'pending', 'Pending', 'Alexander Wright', 'customer@onyx.com', '+91 91234 56789', '45 Royal Heights, Horizon Boulevard', 'Bengaluru', 'Karnataka', '560001', NOW())
        ")->execute([$cust_id, $ord3_num]);
        $ord3_id = $pdo->lastInsertId();

        $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, product_image, price, quantity, subtotal)
            VALUES (?, 6, 'Onyx Celestia Rose Gold Mesh', 'Woman_watch1.jpeg', 11999.00, 1, 11999.00)
        ")->execute([$ord3_id]);

        $messages[] = "✓ 3 Sample customer orders & line items seeded.";
    }

} catch (Exception $e) {
    $success = false;
    $messages[] = "✗ Error: " . $e->getMessage();
}

// Generate rich SVGs for all products, categories, logo and banners if not present
require_once __DIR__ . '/includes/svg_generator.php';
generate_all_onyx_assets();
$messages[] = "✓ High-definition vector graphics generated for all 20 timepieces and store banners.";

// CLI Output or Web HTML Output
if (php_sapi_name() === 'cli') {
    echo "\n=== ONYX WATCH STORE SETUP ===\n";
    foreach ($messages as $msg) {
        echo "$msg\n";
    }
    echo ($success ? "\n[SUCCESS] Setup finished successfully!\n" : "\n[FAILED] Setup encountered errors.\n");
    exit($success ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONYX Setup & Database Seeder</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background-color: #0a0c10;
            color: #e2e8f0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .setup-card {
            background: #12151c;
            border: 1px solid rgba(212, 175, 55, 0.3);
            border-radius: 16px;
            max-width: 650px;
            width: 100%;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6), 0 0 50px rgba(212, 175, 55, 0.05);
        }
        .brand-header {
            text-align: center;
            margin-bottom: 25px;
        }
        .brand-logo {
            font-family: 'Cinzel', serif;
            font-size: 32px;
            letter-spacing: 6px;
            color: #C9A227;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .brand-sub {
            color: #94a3b8;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
            background: <?= $success ? 'rgba(34, 197, 94, 0.15)' : 'rgba(239, 68, 68, 0.15)' ?>;
            color: <?= $success ? '#4ade80' : '#f87171' ?>;
            border: 1px solid <?= $success ? '#22c55e' : '#ef4444' ?>;
        }
        .log-box {
            background: #08090d;
            border: 1px solid #1e2433;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            font-family: 'Consolas', monospace;
            font-size: 13px;
            line-height: 1.8;
            color: #cbd5e1;
            max-height: 250px;
            overflow-y: auto;
        }
        .log-line.success { color: #34d399; }
        .log-line.error { color: #f87171; }
        .account-box {
            background: rgba(201, 162, 39, 0.08);
            border: 1px solid rgba(201, 162, 39, 0.25);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 25px;
            font-size: 14px;
        }
        .account-box strong { color: #C9A227; }
        .btn-group {
            display: flex;
            gap: 15px;
        }
        .btn {
            flex: 1;
            padding: 14px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            text-align: center;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-primary {
            background: #C9A227;
            color: #FFFFFF;
            font-weight: 700;
        }
        .btn-primary:hover {
            background: #8B6F1F;
            box-shadow: 0 4px 15px rgba(201, 162, 39, 0.4);
        }
        .btn-outline {
            background: transparent;
            border: 1px solid #334155;
            color: #cbd5e1;
        }
        .btn-outline:hover {
            border-color: #C9A227;
            color: #C9A227;
        }
    </style>
</head>
<body>

<div class="setup-card">
    <div class="brand-header">
        <div class="brand-logo">O N Y X</div>
        <div class="brand-sub">Haute Horlogerie Database Setup</div>
    </div>

    <div style="text-align: center;">
        <div class="status-badge">
            <?= $success ? '● Database Initialized Successfully' : '● Setup Failed' ?>
        </div>
    </div>

    <div class="log-box">
        <?php foreach ($messages as $msg): ?>
            <div class="log-line <?= strpos($msg, '✓') !== false ? 'success' : (strpos($msg, '✗') !== false ? 'error' : '') ?>">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="account-box">
        <p style="margin-bottom: 6px;"><strong>Admin Credentials:</strong> <code>admin@onyx.com</code> / <code>admin123</code></p>
        <p><strong>Customer Credentials:</strong> <code>customer@onyx.com</code> / <code>customer123</code></p>
    </div>

    <div class="btn-group">
        <a href="index.php" class="btn btn-primary">Open Storefront &rarr;</a>
        <a href="admin/index.php" class="btn btn-outline">Go to Admin Dashboard</a>
    </div>
</div>

</body>
</html>
