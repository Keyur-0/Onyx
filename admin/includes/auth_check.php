<?php
/**
 * ONYX Admin - Authentication Check Middleware
 */
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!is_admin()) {
    set_flash('error', 'Access restricted to ONYX administrators. Please sign in.');
    header('Location: ' . base_url('admin/login.php'));
    exit;
}
