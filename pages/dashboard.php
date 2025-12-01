<?php
session_start();
require_once '../config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : $_SESSION['name'];

// Inisialisasi variabel untuk upcoming bookings
$upcoming_bookings = null;

// Cek apakah tabel bookings dan doctors ada
$tables_exist = true;
try {
    // Ambil data jadwal mendatang dengan nama kolom yang sesuai database
    $stmt = $conn->prepare("
        SELECT 
            b.id,
            b.booking_date as tanggal,
            b.time_slot as waktu,
            b.status,
            b.complaint,
            d.name as doctor_name,
            d.specialization as spesialisasi,
            d.image as foto
        FROM bookings b
        JOIN doctors d ON b.doctor_id = d.id
        WHERE b.patient_id = ? AND b.booking_date >= CURDATE()
        ORDER BY b.booking_date ASC, b.time_slot ASC
        LIMIT 3
    ");
    
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $upcoming_bookings = $stmt->get_result();
    }
} catch (Exception $e) {
    $tables_exist = false;
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Doctor Booking App</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Header dengan Avatar -->
        <div class="dashboard-header">
            <div class="user-profile">
                <div class="user-avatar">
                    <?php 
                    // Ambil initial dari nama
                    $initials = '';
                    $names = explode(' ', $user_name);
                    foreach ($names as $name) {
                        if (!empty($name)) {
                            $initials .= strtoupper(substr($name, 0, 1));
                        }
                        if (strlen($initials) >= 1) break;
                    }
                    echo $initials;
                    ?>
                </div>
                <div class="welcome-text">
                    <p class="greeting">Selamat datang,</p>
                    <h1 class="user-name"><?php echo htmlspecialchars($user_name); ?></h1>
                </div>
            </div>
            <div class="header-actions">
                <button class="icon-btn notification-btn">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button>
                <a href="../auth/logout.php" class="icon-btn logout-btn" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>

        <!-- Menu Cepat -->
        <div class="quick-menu">
            <h2 class="section-title">Menu Cepat</h2>
            <div class="menu-grid">
                <a href="doctors/list.php" class="menu-card">
                    <div class="menu-icon search-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <p class="menu-label">Cari Dokter</p>
                </a>

                <a href="booking/my-bookings.php" class="menu-card">
                    <div class="menu-icon schedule-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <p class="menu-label">Lihat Jadwal</p>
                </a>

                <a href="booking/my-bookings.php?tab=history" class="menu-card">
                    <div class="menu-icon history-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <p class="menu-label">Riwayat Booking</p>
                </a>
            </div>
        </div>

        <!-- Jadwal Mendatang -->
        <div class="upcoming-section">
            <div class="section-header">
                <h2 class="section-title">Jadwal Mendatang</h2>
                <a href="booking/my-bookings.php" class="view-all-link">Lihat Semua</a>
            </div>

            <div class="bookings-list">
                <?php if (!$tables_exist): ?>
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <p><strong>Info:</strong> Terjadi kesalahan saat mengambil data. Silakan hubungi administrator.</p>
                    </div>
                <?php elseif ($upcoming_bookings && $upcoming_bookings->num_rows > 0): ?>
                    <?php while ($booking = $upcoming_bookings->fetch_assoc()): ?>
                        <div class="booking-card">
                            <div class="booking-content">
                                <div class="doctor-avatar">
                                    <?php if (!empty($booking['foto']) && filter_var($booking['foto'], FILTER_VALIDATE_URL)): ?>
                                        <img src="<?php echo htmlspecialchars($booking['foto']); ?>" alt="<?php echo htmlspecialchars($booking['doctor_name']); ?>">
                                    <?php else: ?>
                                        <div class="avatar-placeholder">
                                            <?php 
                                            $initials = '';
                                            $names = explode(' ', $booking['doctor_name']);
                                            foreach ($names as $name) {
                                                if (!empty($name)) {
                                                    $initials .= strtoupper(substr($name, 0, 1));
                                                }
                                                if (strlen($initials) >= 2) break;
                                            }
                                            echo $initials;
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="booking-info">
                                    <h3 class="doctor-name"><?php echo htmlspecialchars($booking['doctor_name']); ?></h3>
                                    <p class="doctor-specialty"><?php echo htmlspecialchars($booking['spesialisasi']); ?></p>
                                    <div class="booking-datetime">
                                        <span class="booking-date">
                                            <i class="far fa-calendar"></i>
                                            <?php 
                                            $date = new DateTime($booking['tanggal']);
                                            setlocale(LC_TIME, 'id_ID.utf8', 'id_ID', 'Indonesian');
                                            echo $date->format('d M Y');
                                            ?>
                                        </span>
                                        <span class="booking-time">
                                            <i class="far fa-clock"></i>
                                            <?php echo htmlspecialchars($booking['waktu']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="booking-status">
                                <?php
                                $status = $booking['status'];
                                $status_class = '';
                                $status_text = '';
                                
                                switch ($status) {
                                    case 'confirmed':
                                        $status_class = 'status-confirmed';
                                        $status_text = 'Terkonfirmasi';
                                        break;
                                    case 'pending':
                                        $status_class = 'status-pending';
                                        $status_text = 'Pending';
                                        break;
                                    case 'completed':
                                        $status_class = 'status-completed';
                                        $status_text = 'Selesai';
                                        break;
                                    case 'cancelled':
                                        $status_class = 'status-cancelled';
                                        $status_text = 'Dibatalkan';
                                        break;
                                    default:
                                        $status_class = 'status-pending';
                                        $status_text = ucfirst($status);
                                }
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="far fa-calendar-times"></i>
                        <p>Belum ada jadwal mendatang</p>
                        <a href="doctors/search.php" class="btn-primary">Cari Dokter</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tips Kesehatan -->
        <div class="health-tips">
            <div class="tip-icon">
                <i class="fas fa-lightbulb"></i>
            </div>
            <div class="tip-content">
                <h3 class="tip-title">Tips Kesehatan Hari Ini</h3>
                <p class="tip-text">Jangan lupa untuk minum air putih minimal 8 gelas sehari untuk menjaga kesehatan tubuh Anda.</p>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>

<?php
if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
?>