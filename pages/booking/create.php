<?php
session_start();

// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

// Koneksi database
$conn = mysqli_connect("localhost", "root", "", "doctor_booking");
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Hanya menerima POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../doctors/list.php");
    exit;
}

// Ambil data booking dari form
$user_id      = $_SESSION['user_id'];
$doctor_id    = mysqli_real_escape_string($conn, $_POST['doctor_id']);
$booking_date = mysqli_real_escape_string($conn, $_POST['booking_date']);
$time_slot    = mysqli_real_escape_string($conn, $_POST['time_slot']);
$complaint    = mysqli_real_escape_string($conn, $_POST['complaint']);

// Validasi form
if (empty($doctor_id) || empty($booking_date) || empty($time_slot) || empty($complaint)) {
    $_SESSION['booking_error'] = "Semua field harus diisi!";
    header("Location: ../doctors/list.php");
    exit;
}

// Insert ke database
$query = "INSERT INTO bookings (patient_id, doctor_id, booking_date, time_slot, complaint, status, created_at)
          VALUES (?, ?, ?, ?, ?, 'pending', NOW())";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "iisss", $user_id, $doctor_id, $booking_date, $time_slot, $complaint);

if (mysqli_stmt_execute($stmt)) {

    $booking_id = mysqli_insert_id($conn);

    // Simpan pesan sukses
    $_SESSION['booking_success'] = "Booking berhasil! Menunggu konfirmasi dokter.";

    // Redirect langsung
    header("Location: lihat_jadwal.php?success=1&id=" . $booking_id);
    exit;
} else {
    $_SESSION['booking_error'] = "Terjadi kesalahan saat menyimpan booking.";
    header("Location: ../doctors/list.php");
    exit;
}

?>
