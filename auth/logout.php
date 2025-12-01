<?php
/**
 * Logout Page
 * File: auth/logout.php
 */

require_once '../config/database.php';

// Destroy semua session
session_destroy();

// Redirect ke login dengan pesan
session_start();
set_flash_message('success', 'Anda berhasil logout. Sampai jumpa!');

header('Location: login.php');
exit;
?>