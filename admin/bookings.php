<?php
/**
 * Admin Bookings Management
 * File: admin/bookings.php
 */

session_start();

$conn = mysqli_connect('localhost', 'root', '', 'doctor_booking');
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

// Handle actions
if (isset($_GET['action'])) {
    $booking_id = mysqli_real_escape_string($conn, $_GET['id']);
    
    switch($_GET['action']) {
        case 'confirm':
            mysqli_query($conn, "UPDATE bookings SET status='confirmed' WHERE id='$booking_id'");
            $success = "Booking berhasil dikonfirmasi!";
            break;
        case 'complete':
            mysqli_query($conn, "UPDATE bookings SET status='completed' WHERE id='$booking_id'");
            $success = "Booking ditandai sebagai selesai!";
            break;
        case 'cancel':
            mysqli_query($conn, "UPDATE bookings SET status='cancelled' WHERE id='$booking_id'");
            $success = "Booking dibatalkan!";
            break;
    }
}

// Filter
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Query
$query = "SELECT b.*, u.name as patient_name, u.email as patient_email, u.phone as patient_phone,
          d.name as doctor_name, d.specialization 
          FROM bookings b
          JOIN users u ON b.patient_id = u.id
          JOIN doctors d ON b.doctor_id = d.id
          WHERE 1=1";

if($status_filter) {
    $query .= " AND b.status='$status_filter'";
}

if($search) {
    $query .= " AND (u.name LIKE '%$search%' OR d.name LIKE '%$search%')";
}

$query .= " ORDER BY b.booking_date DESC, b.created_at DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin</title>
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
            <a href="index.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="bookings.php" class="nav-item active">
                <i class="fas fa-calendar-check"></i>
                <span>Bookings</span>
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
        
        <div class="content-header">
            <div>
                <h1>Manage Bookings</h1>
                <p>Kelola semua booking pasien</p>
            </div>
        </div>

        <?php if(isset($success)): ?>
        <div class="alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="filters-section">
            <form method="GET" class="filters-form">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Cari pasien atau dokter..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <select name="status" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </form>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pasien</th>
                        <th>Dokter</th>
                        <th>Tanggal & Waktu</th>
                        <th>Keluhan</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($booking = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>#<?php echo $booking['id']; ?></td>
                        <td>
                            <div class="patient-info">
                                <strong><?php echo htmlspecialchars($booking['patient_name']); ?></strong>
                                <small><?php echo htmlspecialchars($booking['patient_email']); ?></small>
                                <small><?php echo htmlspecialchars($booking['patient_phone']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="doctor-info">
                                <strong><?php echo htmlspecialchars($booking['doctor_name']); ?></strong>
                                <small><?php echo htmlspecialchars($booking['specialization']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="datetime-info">
                                <i class="far fa-calendar"></i> <?php echo date('d M Y', strtotime($booking['booking_date'])); ?><br>
                                <i class="far fa-clock"></i> <?php echo $booking['time_slot']; ?>
                            </div>
                        </td>
                        <td>
                            <div class="complaint-text">
                                <?php echo htmlspecialchars(substr($booking['complaint'], 0, 50)); ?>
                                <?php if(strlen($booking['complaint']) > 50) echo '...'; ?>
                            </div>
                        </td>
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
                                <?php if($booking['status'] === 'pending'): ?>
                                    <a href="?action=confirm&id=<?php echo $booking['id']; ?>" 
                                       class="btn-action confirm" 
                                       onclick="return confirm('Konfirmasi booking ini?')">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="?action=cancel&id=<?php echo $booking['id']; ?>" 
                                       class="btn-action delete" 
                                       onclick="return confirm('Batalkan booking ini?')">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php elseif($booking['status'] === 'confirmed'): ?>
                                    <a href="?action=complete&id=<?php echo $booking['id']; ?>" 
                                       class="btn-action complete" 
                                       onclick="return confirm('Tandai sebagai selesai?')">
                                        <i class="fas fa-check-double"></i>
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

</body>
</html>