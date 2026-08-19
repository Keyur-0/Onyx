<?php
/**
 * ONYX Watch Store - Customer Header Component
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$page_title = $page_title ?? 'ONYX | Haute Horlogerie & Luxury Timepieces';
$cart_count = get_cart_count($pdo);
$logged_user = get_logged_user($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    
    <!-- Meta Descriptions for SEO -->
    <meta name="description" content="Discover ONYX Haute Horlogerie — Luxury Chronographs, Swiss Automatics, AMOLED Smartwatches, and Limited Edition Masterpieces.">
    <meta name="keywords" content="luxury watches, chronograph, automatic watch, smart watch, titanium watch, tourbillon">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Stylesheet -->
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/onyx_logo.svg') ?>">
</head>
<body>

<?php display_flash_messages(); ?>
<?php require_once __DIR__ . '/navbar.php'; ?>
