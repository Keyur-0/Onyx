<?php
/**
 * ONYX Admin - Header Component
 */
require_once __DIR__ . '/auth_check.php';
$admin_page_title = $admin_page_title ?? 'Admin Dashboard | ONYX';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($admin_page_title) ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Admin Stylesheet -->
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/onyx_logo.svg') ?>">
</head>
<body>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">
        <!-- Top Navbar -->
        <header class="admin-navbar">
            <div class="admin-nav-left">
                <h1><?= htmlspecialchars($admin_page_heading ?? 'Executive Dashboard') ?></h1>
            </div>

            <div class="admin-nav-right">
                <div class="admin-user-pill">
                    <div class="admin-avatar">A</div>
                    <span><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></span>
                </div>
                <a href="<?= base_url('admin/logout.php') ?>" class="btn-adm btn-adm-danger" title="Sign Out">
                    Logout
                </a>
            </div>
        </header>

        <!-- Main Body Container -->
        <div class="admin-body">
            <?php
            $flash_msgs = get_flash_messages();
            foreach ($flash_msgs as $f_msg):
                $cls = $f_msg['type'] === 'success' ? 'adm-flash-success' : 'adm-flash-error';
            ?>
                <div class="adm-flash <?= $cls ?>">
                    <span><?= $f_msg['type'] === 'success' ? '✓' : '⚠' ?></span>
                    <span><?= htmlspecialchars($f_msg['message']) ?></span>
                </div>
            <?php endforeach; ?>
