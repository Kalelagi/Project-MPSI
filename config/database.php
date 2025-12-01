<?php
/**
 * Database Configuration
 * File: config/database.php
 */

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'doctor_booking');

// Koneksi ke database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset UTF-8
mysqli_set_charset($conn, "utf8");

// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Function untuk membersihkan input dari XSS dan SQL Injection
 */
if (!function_exists('clean_input')) {
    function clean_input($data) {
        global $conn;
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return mysqli_real_escape_string($conn, $data);
    }
}

/**
 * Function untuk cek apakah user sudah login
 */
if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

/**
 * Function untuk cek apakah user adalah admin
 */
if (!function_exists('is_admin')) {
    function is_admin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}

/**
 * Function untuk redirect jika belum login
 */
if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            header('Location: /doctor-booking-app/auth/login.php');
            exit;
        }
    }
}

/**
 * Function untuk redirect jika bukan admin
 */
if (!function_exists('require_admin')) {
    function require_admin() {
        if (!is_admin()) {
            header('Location: /doctor-booking-app/pages/dashboard.php');
            exit;
        }
    }
}

/**
 * Function untuk mendapatkan data user yang sedang login
 */
if (!function_exists('get_current_user')) {
    function get_current_user() {
        if (!is_logged_in()) {
            return null;
        }
        
        global $conn;
        $user_id = $_SESSION['user_id'];
        $query = "SELECT * FROM users WHERE id = '$user_id' LIMIT 1";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) === 1) {
            return mysqli_fetch_assoc($result);
        }
        
        return null;
    }
}

/**
 * Function untuk format rupiah
 */
if (!function_exists('format_rupiah')) {
    function format_rupiah($angka) {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

/**
 * Function untuk format tanggal Indonesia
 */
if (!function_exists('format_tanggal')) {
    function format_tanggal($tanggal) {
        $bulan = array(
            1 => 'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember'
        );
        
        $pecahkan = explode('-', $tanggal);
        
        return $pecahkan[2] . ' ' . $bulan[(int)$pecahkan[1]] . ' ' . $pecahkan[0];
    }
}

/**
 * Function untuk generate alert message
 */
if (!function_exists('set_flash_message')) {
    function set_flash_message($type, $message) {
        $_SESSION['flash_type'] = $type; // success, error, warning, info
        $_SESSION['flash_message'] = $message;
    }
}

/**
 * Function untuk menampilkan flash message
 */
if (!function_exists('get_flash_message')) {
    function get_flash_message() {
        if (isset($_SESSION['flash_message'])) {
            $type = $_SESSION['flash_type'];
            $message = $_SESSION['flash_message'];
            
            unset($_SESSION['flash_type']);
            unset($_SESSION['flash_message']);
            
            $color_class = '';
            switch ($type) {
                case 'success':
                    $color_class = 'bg-green-100 border-green-400 text-green-700';
                    break;
                case 'error':
                    $color_class = 'bg-red-100 border-red-400 text-red-700';
                    break;
                case 'warning':
                    $color_class = 'bg-yellow-100 border-yellow-400 text-yellow-700';
                    break;
                case 'info':
                    $color_class = 'bg-blue-100 border-blue-400 text-blue-700';
                    break;
            }
            
            return '<div class="' . $color_class . ' border px-4 py-3 rounded-lg mb-4">' . $message . '</div>';
        }
        
        return '';
    }
}

/**
 * Base URL untuk aplikasi
 */
define('BASE_URL', 'http://localhost/doctor-booking-app');

?>