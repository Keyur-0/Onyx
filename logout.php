<?php
/**
 * ONYX Watch Store - Logout Controller
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Unset user session
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);
unset($_SESSION['user_role']);

set_flash('info', 'You have been safely signed out. We hope to see you again soon.');
header('Location: ' . base_url('login.php'));
exit;
