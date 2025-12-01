<?php
/**
 * Admin Dashboard
 * File: admin/index.php
 */

session_start();

// Database connection
$conn = mysqli_connect('localhost', 'root', '', 'doctor_booking');
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Check if admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

// Get statistics
$stats = [
    'total_bookings' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings"))['count'],
    'pending_bookings' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE status='pending'"))['count'],
    'total_doctors' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM doctors"))['count'],
    'total_users' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='patient'"))['count']
];

// Get recent bookings
$recent_bookings = mysqli_query($conn, "
    SELECT b.*, u.name as patient_name, d.name as doctor_name 
    FROM bookings b
    JOIN users u ON b.patient_id = u.id
    JOIN doctors d ON b.doctor_id = d.id
    ORDER BY b.created_at DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Project MPSI</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-heartbeat"></i>
            <h2>HealthCare+</h2>
        </div>
        
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-item active">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="bookings.php" class="nav-item">
                <i class="fas fa-calendar-check"></i>
                <span>Bookings</span>
                <?php if($stats['pending_bookings'] > 0): ?>
                    <span class="badge"><?php echo $stats['pending_bookings']; ?></span>
                <?php endif; ?>
            </a>
            <a href="doctors.php" class="nav-item">
                <i class="fas fa-user-md"></i>
                <span>Dokter</span>
            </a>
            <a href="users.php" class="nav-item">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            <a href="../auth/logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        
        <!-- Header -->
        <div class="content-header">
            <div>
                <h1>Dashboard</h1>
                <p>Selamat datang, <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
            </div>
            <div class="header-actions">
                <button class="btn-icon">
                    <i class="fas fa-bell"></i>
                    <span class="notification-dot"></span>
                </button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_bookings']; ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            
            <div class="stat-card yellow">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending_bookings']; ?></h3>
                    <p>Pending</p>
                </div>
            </div>
            
            <div class="stat-card green">
                <div class="stat-icon">
                    <i class="fas fa-user-md"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_doctors']; ?></h3>
                    <p>Dokter</p>
                </div>
            </div>
            
            <div class="stat-card purple">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Pasien</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section">
            <h2 class="section-title">Quick Actions</h2>
            <div class="quick-actions">
                <a href="bookings.php" class="action-card">
                    <i class="fas fa-check-circle"></i>
                    <span>Konfirmasi Booking</span>
                </a>
                <a href="doctors.php?action=add" class="action-card">
                    <i class="fas fa-user-plus"></i>
                    <span>Tambah Dokter</span>
                </a>
                <a href="users.php" class="action-card">
                    <i class="fas fa-users-cog"></i>
                    <span>Manage Users</span>
                </a>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">Recent Bookings</h2>
                <a href="bookings.php" class="view-all">View All</a>
            </div>
            
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pasien</th>
                            <th>Dokter</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($booking = mysqli_fetch_assoc($recent_bookings)): ?>
                        <tr>
                            <td>#<?php echo $booking['id']; ?></td>
                            <td><?php echo htmlspecialchars($booking['patient_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['doctor_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($booking['booking_date'])); ?></td>
                            <td><?php echo $booking['time_slot']; ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                switch($booking['status']) {
                                    case 'pending':
                                        $status_class = 'status-pending';
                                        $status_text = 'Pending';
                                        break;
                                    case 'confirmed':
                                        $status_class = 'status-confirmed';
                                        $status_text = 'Confirmed';
                                        break;
                                    case 'completed':
                                        $status_class = 'status-completed';
                                        $status_text = 'Completed';
                                        break;
                                    case 'cancelled':
                                        $status_class = 'status-cancelled';
                                        $status_text = 'Cancelled';
                                        break;
                                }
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="bookings.php?id=<?php echo $booking['id']; ?>" class="btn-action view">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if($booking['status'] === 'pending'): ?>
                                    <a href="bookings.php?action=confirm&id=<?php echo $booking['id']; ?>" class="btn-action confirm">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>