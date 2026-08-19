<?php
/**
 * ONYX Watch Store - High Fidelity SVG Visual Asset Generator
 * Luxury Palette: Background #FAFAFA | Primary #1A1A1A | Muted Gold #C9A227 | Charcoal #2B2B2B | Hover #8B6F1F
 */

function generate_all_onyx_assets() {
    $prod_dir = __DIR__ . '/../assets/images/products/';
    $banner_dir = __DIR__ . '/../assets/images/banners/';
    $logo_dir = __DIR__ . '/../assets/images/logo/';

    if (!file_exists($prod_dir)) mkdir($prod_dir, 0777, true);
    if (!file_exists($banner_dir)) mkdir($banner_dir, 0777, true);
    if (!file_exists($logo_dir)) mkdir($logo_dir, 0777, true);

    // 1. Logo (Muted Gold #C9A227 & White / Charcoal)
    $logo_svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 60" width="240" height="60">
        <defs>
            <linearGradient id="goldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#E8D382"/>
                <stop offset="50%" stop-color="#C9A227"/>
                <stop offset="100%" stop-color="#8B6F1F"/>
            </linearGradient>
            <linearGradient id="gemGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#FFFFFF"/>
                <stop offset="100%" stop-color="#C9A227"/>
            </linearGradient>
        </defs>
        <!-- Diamond Geometric Icon -->
        <g transform="translate(15, 12)">
            <polygon points="18,0 36,18 18,36 0,18" fill="none" stroke="url(#goldGrad)" stroke-width="2.5"/>
            <polygon points="18,7 29,18 18,29 7,18" fill="url(#gemGrad)" opacity="0.35"/>
            <circle cx="18" cy="18" r="3" fill="#E8D382"/>
        </g>
        <!-- Brand Typography -->
        <text x="65" y="38" font-family="\'Cinzel\', \'Georgia\', serif" font-size="28" font-weight="700" letter-spacing="7" fill="#FFFFFF">ONYX</text>
        <text x="66" y="50" font-family="\'Plus Jakarta Sans\', sans-serif" font-size="7.5" font-weight="600" letter-spacing="3.5" fill="#C9A227">HAUTE HORLOGERIE</text>
    </svg>';
    file_put_contents($logo_dir . 'onyx_logo.svg', $logo_svg);

    // 2. Category SVGs (Charcoal #2B2B2B backgrounds, Muted Gold #C9A227 accents, White Typography)
    $categories = [
        'cat_men.svg' => ['title' => "MEN'S COLLECTION", 'sub' => 'CHRONOGRAPHS & DIVERS', 'accent' => '#C9A227', 'bg1' => '#242424', 'bg2' => '#363636', 'type' => 'chrono'],
        'cat_women.svg' => ['title' => "WOMEN'S COLLECTION", 'sub' => 'ROSE GOLD & DIAMONDS', 'accent' => '#E8D382', 'bg1' => '#2A2624', 'bg2' => '#3B3430', 'type' => 'rose'],
        'cat_smart.svg' => ['title' => "SMARTWEAR", 'sub' => 'AMOLED & BIOMETRICS', 'accent' => '#C9A227', 'bg1' => '#1F2428', 'bg2' => '#2D343A', 'type' => 'smart'],
        'cat_luxury.svg' => ['title' => "LIMITED MASTERPIECES", 'sub' => 'FLYING TOURBILLONS', 'accent' => '#DFBE55', 'bg1' => '#22201D', 'bg2' => '#38332A', 'type' => 'tourbillon']
    ];

    foreach ($categories as $file => $cfg) {
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 400' width='600' height='400'>
            <defs>
                <linearGradient id='bg_{$cfg['type']}' x1='0%' y1='0%' x2='100%' y2='100%'>
                    <stop offset='0%' stop-color='{$cfg['bg1']}'/>
                    <stop offset='100%' stop-color='{$cfg['bg2']}'/>
                </linearGradient>
                <radialGradient id='glow_{$cfg['type']}' cx='50%' cy='45%' r='60%'>
                    <stop offset='0%' stop-color='{$cfg['accent']}' stop-opacity='0.25'/>
                    <stop offset='100%' stop-color='{$cfg['bg1']}' stop-opacity='0'/>
                </radialGradient>
            </defs>
            <rect width='600' height='400' fill='url(#bg_{$cfg['type']})'/>
            <rect width='600' height='400' fill='url(#glow_{$cfg['type']})'/>
            <!-- Geometric Dial Ring -->
            <circle cx='300' cy='180' r='120' fill='none' stroke='{$cfg['accent']}' stroke-width='1.5' opacity='0.3' stroke-dasharray='4,4'/>
            <circle cx='300' cy='180' r='90' fill='none' stroke='{$cfg['accent']}' stroke-width='2' opacity='0.6'/>
            <circle cx='300' cy='180' r='60' fill='none' stroke='{$cfg['accent']}' stroke-width='1' opacity='0.4'/>
            <polygon points='300,100 305,180 300,185 295,180' fill='#FFFFFF'/>
            <polygon points='360,180 300,185 300,175' fill='{$cfg['accent']}' opacity='0.8'/>
            <circle cx='300' cy='180' r='6' fill='#FFFFFF'/>
            <!-- Title & Label -->
            <text x='300' y='320' font-family='\"Cinzel\", serif' font-size='22' font-weight='700' letter-spacing='5' fill='#FFFFFF' text-anchor='middle'>{$cfg['title']}</text>
            <text x='300' y='345' font-family='\"Plus Jakarta Sans\", sans-serif' font-size='11' font-weight='600' letter-spacing='3' fill='{$cfg['accent']}' text-anchor='middle'>{$cfg['sub']}</text>
        </svg>";
        file_put_contents($banner_dir . $file, $svg);
    }

    // 3. 20 Specific Watches SVGs
    $watch_designs = [
        'watch_m1.svg' => ['name' => 'CHRONO STEALTH', 'color' => '#2B2B2B', 'accent' => '#C9A227', 'dial' => '#1A1A1A', 'strap' => '#222222', 'theme' => 'chrono_dark'],
        'watch_m2.svg' => ['name' => 'ROYAL GRANDEUR', 'color' => '#C9A227', 'accent' => '#FFFFFF', 'dial' => '#2A251B', 'strap' => '#3E2A1A', 'theme' => 'steel_blue'],
        'watch_m3.svg' => ['name' => 'AERONAUT AVIATOR', 'color' => '#52525B', 'accent' => '#C9A227', 'dial' => '#182433', 'strap' => '#3F3F46', 'theme' => 'pilot_blue'],
        'watch_m4.svg' => ['name' => 'VANGUARD DIVER', 'color' => '#2B2B2B', 'accent' => '#C9A227', 'dial' => '#14222E', 'strap' => '#27272A', 'theme' => 'diver_steel'],
        'watch_m5.svg' => ['name' => 'HERITAGE SLIM', 'color' => '#A1A1AA', 'accent' => '#C9A227', 'dial' => '#F4F4F6', 'strap' => '#71717A', 'theme' => 'silver_minimal'],
        'watch_w2.svg' => ['name' => 'BELLA DIAMOND', 'color' => '#C9A227', 'accent' => '#FFFFFF', 'dial' => '#FAFAFA', 'strap' => '#2B2B2B', 'theme' => 'mop_diamond'],
        'watch_w3.svg' => ['name' => 'PETITE CHIC', 'color' => '#C9A227', 'accent' => '#FFFFFF', 'dial' => '#FFFDF5', 'strap' => '#A37E2C', 'theme' => 'petite_ice'],
        'watch_w4.svg' => ['name' => 'ECLIPSE CERAMIC', 'color' => '#1A1A1A', 'accent' => '#C9A227', 'dial' => '#141414', 'strap' => '#222222', 'theme' => 'ceramic_noir'],
        'watch_w5.svg' => ['name' => 'SOLSTICE SUNRAY', 'color' => '#D4D4D8', 'accent' => '#C9A227', 'dial' => '#FAFAFA', 'strap' => '#71717A', 'theme' => 'sunray_steel'],
        'watch_s1.svg' => ['name' => 'APEX CONNECTED', 'color' => '#2B2B2B', 'accent' => '#C9A227', 'dial' => '#141414', 'strap' => '#262626', 'theme' => 'amoled_smart'],
        'watch_s2.svg' => ['name' => 'PULSE ACTIVE', 'color' => '#3F3F46', 'accent' => '#C9A227', 'dial' => '#18181B', 'strap' => '#2B2B2B', 'theme' => 'sport_smart'],
        'watch_s3.svg' => ['name' => 'HORIZON GPS', 'color' => '#2B2B2B', 'accent' => '#C9A227', 'dial' => '#1A1A1A', 'strap' => '#3F3F46', 'theme' => 'rugged_gps'],
        'watch_s4.svg' => ['name' => 'AURA VELVET', 'color' => '#C9A227', 'accent' => '#FFFFFF', 'dial' => '#262626', 'strap' => '#C9A227', 'theme' => 'wellness_smart'],
        'watch_s5.svg' => ['name' => 'VECTOR HYBRID', 'color' => '#52525B', 'accent' => '#C9A227', 'dial' => '#1F1F23', 'strap' => '#2B2B2B', 'theme' => 'hybrid_eink'],
        'watch_l1.svg' => ['name' => 'TOURBILLON IMPERIAL', 'color' => '#C9A227', 'accent' => '#FFFFFF', 'dial' => '#1C1914', 'strap' => '#2A2015', 'theme' => 'open_tourbillon'],
        'watch_l2.svg' => ['name' => 'SOVEREIGN SKELETON', 'color' => '#E4E4E7', 'accent' => '#C9A227', 'dial' => '#1A1A1A', 'strap' => '#2B2B2B', 'theme' => 'skeleton_plat'],
        'watch_l3.svg' => ['name' => 'DAMASCUS CHRONO', 'color' => '#71717A', 'accent' => '#C9A227', 'dial' => '#27272A', 'strap' => '#3F3F46', 'theme' => 'damascus_pattern'],
        'watch_l4.svg' => ['name' => 'METEORITE CELESTIAL', 'color' => '#A1A1AA', 'accent' => '#C9A227', 'dial' => '#18181B', 'strap' => '#222222', 'theme' => 'meteorite_moon'],
        'watch_l5.svg' => ['name' => 'MONACO HERITAGE', 'color' => '#C9A227', 'accent' => '#FFFFFF', 'dial' => '#1E242B', 'strap' => '#2B2B2B', 'theme' => 'square_rally']
    ];

    foreach ($watch_designs as $filename => $w) {
        $svg = render_watch_svg($w);
        file_put_contents($prod_dir . $filename, $svg);
    }
}

function render_watch_svg($w) {
    $accent = $w['accent'];
    $bezel = $w['color'];
    $dial = $w['dial'];
    $strap = $w['strap'];
    $name = $w['name'];
    $theme = $w['theme'];

    $is_smart = (strpos($theme, 'smart') !== false || strpos($theme, 'hybrid') !== false);
    $is_square = ($theme === 'square_rally');
    $is_tourbillon = (strpos($theme, 'tourbillon') !== false || strpos($theme, 'skeleton') !== false);

    $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 500 500' width='500' height='500'>
        <defs>
            <linearGradient id='bezelGrad_{$theme}' x1='0%' y1='0%' x2='100%' y2='100%'>
                <stop offset='0%' stop-color='{$bezel}'/>
                <stop offset='50%' stop-color='{$accent}'/>
                <stop offset='100%' stop-color='{$bezel}'/>
            </linearGradient>
            <radialGradient id='dialGrad_{$theme}' cx='45%' cy='45%' r='55%'>
                <stop offset='0%' stop-color='{$dial}' stop-opacity='0.95'/>
                <stop offset='100%' stop-color='#000000'/>
            </radialGradient>
            <linearGradient id='strapGrad_{$theme}' x1='0%' y1='0%' x2='100%' y2='0%'>
                <stop offset='0%' stop-color='{$strap}'/>
                <stop offset='50%' stop-color='#3D3628'/>
                <stop offset='100%' stop-color='{$strap}'/>
            </linearGradient>
            <filter id='dropShadow_{$theme}' x='-20%' y='-20%' width='140%' height='140%'>
                <feDropShadow dx='0' dy='10' stdDeviation='14' flood-color='#000000' flood-opacity='0.25'/>
            </filter>
        </defs>

        <!-- Subtle halo -->
        <circle cx='250' cy='250' r='200' fill='{$accent}' opacity='0.06'/>

        <!-- Straps (Top and Bottom) -->
        <g filter='url(#dropShadow_{$theme})'>";

    if ($is_square) {
        $svg .= "
            <rect x='180' y='30' width='140' height='120' rx='8' fill='{$strap}' stroke='#222' stroke-width='1.5'/>
            <rect x='180' y='350' width='140' height='120' rx='8' fill='{$strap}' stroke='#222' stroke-width='1.5'/>
            <!-- Stitching in Muted Gold -->
            <line x1='192' y1='30' x2='192' y2='150' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='5,4' opacity='0.8'/>
            <line x1='308' y1='30' x2='308' y2='150' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='5,4' opacity='0.8'/>
            <line x1='192' y1='350' x2='192' y2='470' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='5,4' opacity='0.8'/>
            <line x1='308' y1='350' x2='308' y2='470' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='5,4' opacity='0.8'/>
        ";
    } else {
        $svg .= "
            <path d='M175,50 L325,50 L315,160 L185,160 Z' fill='{$strap}' stroke='#222' stroke-width='1.5'/>
            <path d='M185,340 L315,340 L325,450 L175,450 Z' fill='{$strap}' stroke='#222' stroke-width='1.5'/>
            <!-- Stitching -->
            <path d='M190,50 L198,160' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='4,4' opacity='0.7'/>
            <path d='M310,50 L302,160' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='4,4' opacity='0.7'/>
            <path d='M198,340 L190,450' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='4,4' opacity='0.7'/>
            <path d='M302,340 L310,450' stroke='{$accent}' stroke-width='1.5' stroke-dasharray='4,4' opacity='0.7'/>
        ";
    }

    $svg .= "</g>";

    // Watch Case & Crown
    $svg .= "
        <!-- Crown & Pushers -->
        <rect x='390' y='235' width='16' height='30' rx='4' fill='url(#bezelGrad_{$theme})' stroke='#111' stroke-width='1'/>
        <rect x='385' y='185' width='12' height='18' rx='3' fill='url(#bezelGrad_{$theme})' stroke='#111' stroke-width='1'/>
        <rect x='385' y='295' width='12' height='18' rx='3' fill='url(#bezelGrad_{$theme})' stroke='#111' stroke-width='1'/>
    ";

    if ($is_square) {
        $svg .= "
            <!-- Square Cushion Bezel -->
            <rect x='110' y='110' width='280' height='280' rx='45' fill='url(#bezelGrad_{$theme})' filter='url(#dropShadow_{$theme})' stroke='#1A1A1A' stroke-width='2'/>
            <rect x='125' y='125' width='250' height='250' rx='35' fill='url(#dialGrad_{$theme})' stroke='{$accent}' stroke-width='1.5'/>
        ";
    } else {
        $svg .= "
            <!-- Circular Bezel Outer & Inner -->
            <circle cx='250' cy='250' r='145' fill='url(#bezelGrad_{$theme})' filter='url(#dropShadow_{$theme})' stroke='#1A1A1A' stroke-width='2'/>
            <circle cx='250' cy='250' r='130' fill='none' stroke='{$bezel}' stroke-width='8'/>
            <circle cx='250' cy='250' r='122' fill='url(#dialGrad_{$theme})' stroke='{$accent}' stroke-width='1.5'/>
        ";
    }

    // Dial Details depending on type
    if ($is_smart) {
        $svg .= "
            <!-- Smartwatch UI -->
            <circle cx='250' cy='250' r='112' fill='#141414'/>
            <!-- Activity Ring in Gold & White -->
            <circle cx='250' cy='250' r='96' fill='none' stroke='#333333' stroke-width='6'/>
            <circle cx='250' cy='250' r='96' fill='none' stroke='{$accent}' stroke-width='6' stroke-dasharray='420, 200' stroke-linecap='round'/>
            <circle cx='250' cy='250' r='84' fill='none' stroke='#E8D382' stroke-width='5' stroke-dasharray='310, 200' stroke-linecap='round'/>
            <!-- Digital Time in White & Gold -->
            <text x='250' y='235' font-family='\"Plus Jakarta Sans\", sans-serif' font-size='44' font-weight='700' fill='#FFFFFF' text-anchor='middle'>10:08</text>
            <text x='250' y='265' font-family='\"Plus Jakarta Sans\", sans-serif' font-size='13' font-weight='600' letter-spacing='2' fill='{$accent}' text-anchor='middle'>ONYX OS • 72 BPM</text>
            <text x='250' y='295' font-family='\"Plus Jakarta Sans\", sans-serif' font-size='11' fill='#A1A1AA' text-anchor='middle'>8,450 STEPS • 84%</text>
        ";
    } elseif ($is_tourbillon) {
        $svg .= "
            <!-- Skeleton / Tourbillon Mechanics -->
            <circle cx='250' cy='250' r='110' fill='none' stroke='{$accent}' stroke-width='1' stroke-dasharray='2, 10'/>
            <circle cx='250' cy='305' r='38' fill='#1F1D19' stroke='{$accent}' stroke-width='2'/>
            <circle cx='250' cy='305' r='30' fill='none' stroke='#FFFFFF' stroke-width='1.5' stroke-dasharray='4,4'/>
            <!-- Tourbillon Bridge -->
            <path d='M225,305 L275,305 M250,280 L250,330' stroke='{$accent}' stroke-width='3' stroke-linecap='round'/>
            <circle cx='250' cy='305' r='6' fill='#C9A227'/>
            <!-- Top Subdial -->
            <circle cx='250' cy='190' r='28' fill='#24201A' stroke='{$accent}' stroke-width='1'/>
            <text x='250' y='178' font-family='\"Cinzel\", serif' font-size='11' font-weight='700' letter-spacing='2' fill='#FFFFFF' text-anchor='middle'>ONYX</text>
            <text x='250' y='198' font-family='\"Cinzel\", serif' font-size='8' letter-spacing='1' fill='{$accent}' text-anchor='middle'>TOURBILLON</text>
            <!-- Hands -->
            <polygon points='250,246 254,160 250,152 246,160' fill='#FFFFFF' stroke='#000' stroke-width='0.5'/>
            <polygon points='246,250 315,254 322,250 315,246' fill='{$accent}' opacity='0.9'/>
            <circle cx='250' cy='250' r='6' fill='{$accent}' stroke='#000' stroke-width='1'/>
        ";
    } else {
        $svg .= "
            <!-- Analog Chronograph / Classic Dial -->
            <circle cx='250' cy='250' r='112' fill='none' stroke='{$accent}' stroke-width='1' opacity='0.4'/>
            <g stroke='{$accent}' stroke-width='2.5' stroke-linecap='round'>
                <line x1='250' y1='140' x2='250' y2='155'/>
                <line x1='250' y1='345' x2='250' y2='360'/>
                <line x1='140' y1='250' x2='155' y2='250'/>
                <line x1='345' y1='250' x2='360' y2='250'/>
                <line x1='172' y1='172' x2='182' y2='182'/>
                <line x1='328' y1='172' x2='318' y2='182'/>
                <line x1='172' y1='328' x2='182' y2='318'/>
                <line x1='328' y1='328' x2='318' y2='318'/>
            </g>
            <!-- Subdials in Charcoal/Gold -->
            <circle cx='210' cy='250' r='18' fill='#242424' stroke='{$accent}' stroke-width='1' opacity='0.9'/>
            <circle cx='290' cy='250' r='18' fill='#242424' stroke='{$accent}' stroke-width='1' opacity='0.9'/>
            <circle cx='250' cy='290' r='18' fill='#242424' stroke='{$accent}' stroke-width='1' opacity='0.9'/>
            <!-- Brand Badge in Crisp White -->
            <text x='250' y='200' font-family='\"Cinzel\", serif' font-size='14' font-weight='700' letter-spacing='3' fill='#FFFFFF' text-anchor='middle'>ONYX</text>
            <text x='250' y='212' font-family='\"Plus Jakarta Sans\", sans-serif' font-size='7' letter-spacing='2' fill='{$accent}' text-anchor='middle'>AUTOMATIC</text>
            <!-- Date Window -->
            <rect x='280' y='278' width='22' height='14' rx='2' fill='#FFFFFF' stroke='#000' stroke-width='0.5'/>
            <text x='291' y='289' font-family='\"Plus Jakarta Sans\", sans-serif' font-size='9' font-weight='700' fill='#1A1A1A' text-anchor='middle'>18</text>
            <!-- Hands in White & Gold -->
            <polygon points='250,245 254,165 250,155 246,165' fill='#FFFFFF' stroke='#000' stroke-width='0.5'/>
            <polygon points='245,250 320,254 330,250 320,246' fill='{$accent}' opacity='0.95' stroke='#000' stroke-width='0.5'/>
            <!-- Second Hand in Muted Gold -->
            <line x1='250' y1='275' x2='250' y2='148' stroke='{$accent}' stroke-width='1.5'/>
            <circle cx='250' cy='250' r='5' fill='{$accent}' stroke='#000' stroke-width='1'/>
        ";
    }

    // Crystal Glare Overlay
    $svg .= "
        <path d='M160,160 Q250,120 340,160 A122,122 0 0,0 160,160 Z' fill='#FFFFFF' opacity='0.12'/>
    </svg>";

    return $svg;
}
