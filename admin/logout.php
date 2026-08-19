<?php
/**
 * ONYX Admin - Logout Controller
 */
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);
unset($_SESSION['user_role']);

set_flash('info', 'Admin session terminated.');
header('Location: ' . base_url('admin/login.php'));
exit;
