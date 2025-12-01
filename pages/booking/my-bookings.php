<?php
session_start();
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'upcoming';

// Query booking
if ($tab === 'history') {
    $query = "
        SELECT b.*, d.name AS doctor_name, d.specialization, d.image 
        FROM bookings b
        JOIN doctors d ON b.doctor_id = d.id
        WHERE b.patient_id = ? 
        AND (b.status = 'completed' OR b.status = 'cancelled')
        ORDER BY b.booking_date DESC
    ";
} else {
    $query = "
        SELECT b.*, d.name AS doctor_name, d.specialization, d.image 
        FROM bookings b
        JOIN doctors d ON b.doctor_id = d.id
        WHERE b.patient_id = ? 
        AND b.booking_date >= CURDATE()
        ORDER BY b.booking_date ASC
    ";
}

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Booking</title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- HEADER GAYA BARU -->
<div class="page-header" style="padding:15px; display:flex; align-items:center; gap:15px; border-bottom:1px solid #e5e7eb;">
    <button class="back-btn"
            onclick="window.location.href='../dashboard.php'"
            style="background:none; border:none; font-size:20px; cursor:pointer;">
        <i class="fas fa-arrow-left"></i>
    </button>
    <h1 class="page-title" style="font-size:20px; font-weight:600;">Booking Saya</h1>
</div>

<div class="dashboard-container" style="margin-top: 20px;">

    <!-- Judul Lama Tetap Ada Jika Kamu Mau -->
    <h1 class="section-title" style="margin-bottom: 20px;">Jadwal Booking Anda</h1>

    <!-- Tabs -->
    <div style="display: flex; gap: 10px; margin-bottom: 20px;">
        <a href="my-bookings.php"
           style="padding: 10px 18px; border-radius: 8px; text-decoration:none; font-weight:500;
           <?php echo ($tab=='upcoming') 
                ? 'background:#3B82F6; color:white;' 
                : 'background:white; color:#1F2937; border:1px solid #E5E7EB;'; ?>">
            Jadwal Mendatang
        </a>

        <a href="my-bookings.php?tab=history"
           style="padding: 10px 18px; border-radius: 8px; text-decoration:none; font-weight:500;
           <?php echo ($tab=='history') 
                ? 'background:#3B82F6; color:white;' 
                : 'background:white; color:#1F2937; border:1px solid #E5E7EB;'; ?>">
            Riwayat Booking
        </a>
    </div>

    <!-- Booking List -->
    <div class="bookings-list">
        <?php if ($result->num_rows === 0): ?>
            <div class="empty-state">
                <i class="far fa-calendar-times"></i>
                <p><?php echo ($tab=='history') ? "Belum ada riwayat booking." : "Belum ada jadwal mendatang."; ?></p>
                <?php if ($tab != 'history'): ?>
                    <a href="../doctors/list.php" class="btn-primary">Cari Dokter</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php while ($booking = $result->fetch_assoc()): ?>
            <div class="booking-card">
                <div class="booking-content">
                    <div class="doctor-avatar">
                        <?php if (!empty($booking['image']) && filter_var($booking['image'], FILTER_VALIDATE_URL)): ?>
                            <img src="<?php echo htmlspecialchars($booking['image']); ?>" alt="Doctor">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($booking['doctor_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="booking-info">
                        <h3 class="doctor-name"><?php echo htmlspecialchars($booking['doctor_name']); ?></h3>
                        <p class="doctor-specialty"><?php echo htmlspecialchars($booking['specialization']); ?></p>

                        <div class="booking-datetime">
                            <span class="booking-date">
                                <i class="far fa-calendar"></i>
                                <?php echo date("d M Y", strtotime($booking['booking_date'])); ?>
                            </span>
                            <span class="booking-time">
                                <i class="far fa-clock"></i>
                                <?php echo htmlspecialchars($booking['time_slot']); ?>
                            </span>
                        </div>

                        <p style="font-size: 13px; color:#6B7280; margin-top:8px;">
                            Keluhan: <?php echo htmlspecialchars($booking['complaint']); ?>
                        </p>
                    </div>
                </div>

                <div class="booking-status">
                    <?php
                        $status = $booking['status'];
                        $class = "status-pending";
                        $text = "Pending";

                        if ($status == 'confirmed') { $class="status-confirmed"; $text="Terkonfirmasi"; }
                        if ($status == 'completed') { $class="status-completed"; $text="Selesai"; }
                        if ($status == 'cancelled') { $class="status-cancelled"; $text="Dibatalkan"; }
                    ?>
                    <span class="status-badge <?php echo $class; ?>"><?php echo $text; ?></span>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

</div>

</body>
</html>

<?php 
$stmt->close(); 
$conn->close(); 
?>
