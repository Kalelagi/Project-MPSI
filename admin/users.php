<?php
/**
 * Admin Users Management
 * File: admin/users.php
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

// Handle Add/Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    
    if(isset($_POST['user_id']) && !empty($_POST['user_id'])) {
        // Update
        $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
        
        if(!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $query = "UPDATE users SET 
                      name='$name', email='$email', phone='$phone', role='$role',
                      address='$address', date_of_birth='$date_of_birth', gender='$gender',
                      password='$password'
                      WHERE id='$user_id'";
        } else {
            $query = "UPDATE users SET 
                      name='$name', email='$email', phone='$phone', role='$role',
                      address='$address', date_of_birth='$date_of_birth', gender='$gender'
                      WHERE id='$user_id'";
        }
        
        mysqli_query($conn, $query);
        $success = "User berhasil diupdate!";
    } else {
        // Insert
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $query = "INSERT INTO users (name, email, password, phone, role, address, date_of_birth, gender)
                  VALUES ('$name', '$email', '$password', '$phone', '$role', '$address', '$date_of_birth', '$gender')";
        
        if(mysqli_query($conn, $query)) {
            $success = "User berhasil ditambahkan!";
        } else {
            $error = "Email sudah terdaftar!";
        }
    }
}

// Handle Delete
if(isset($_GET['action']) && $_GET['action'] === 'delete') {
    $user_id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Check if not deleting self
    if($user_id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE id='$user_id'");
        $success = "User berhasil dihapus!";
    } else {
        $error = "Tidak dapat menghapus akun sendiri!";
    }
}

// Get filter
$role_filter = isset($_GET['role_filter']) ? $_GET['role_filter'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";

if(!empty($role_filter)) {
    $query .= " AND role='$role_filter'";
}

if(!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
}

$query .= " ORDER BY created_at DESC";
$users = mysqli_query($conn, $query);
$total_users = mysqli_num_rows($users);

// Get user for edit
$edit_user = null;
if(isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $user_id = mysqli_real_escape_string($conn, $_GET['id']);
    $edit_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
}

// Get statistics
$stats = [
    'total_patients' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='patient'"))['count'],
    'total_admins' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='admin'"))['count'],
    'verified_users' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_verified=TRUE"))['count']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Inline CSS untuk memastikan styling diterapkan */
        .stats-grid-small {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card-small {
            background: white;
            border-radius: 12px;
            padding: 20px 24px;
            display: flex;
            gap: 16px;
            align-items: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
        }

        .stat-card-small.blue { border-left-color: #3B82F6; }
        .stat-card-small.purple { border-left-color: #A855F7; }
        .stat-card-small.green { border-left-color: #10B981; }

        .stat-icon-small {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .blue .stat-icon-small { background: #DBEAFE; color: #3B82F6; }
        .purple .stat-icon-small { background: #F3E8FF; color: #A855F7; }
        .green .stat-icon-small { background: #D1FAE5; color: #10B981; }

        .stat-info-small h4 {
            font-size: 24px;
            color: #1F2937;
            margin: 0 0 4px 0;
            font-weight: 600;
        }

        .stat-info-small p {
            color: #6B7280;
            font-size: 13px;
            font-weight: 500;
            margin: 0;
        }

        .filter-search-section {
            background: white;
            padding: 20px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .filter-search-grid {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 12px;
            align-items: center;
        }

        .search-box-admin {
            position: relative;
            width: 100%;
        }

        .search-box-admin i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9CA3AF;
            font-size: 16px;
        }

        .search-box-admin input {
            width: 100%;
            padding: 11px 16px 11px 44px;
            border: 1.5px solid #E5E7EB;
            border-radius: 8px;
            font-size: 14px;
        }

        .filter-select-admin {
            padding: 11px 16px;
            border: 1.5px solid #E5E7EB;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            cursor: pointer;
            min-width: 150px;
        }

        .btn-reset-admin {
            padding: 11px 20px;
            background: #FEE2E2;
            color: #991B1B;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .results-count {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #F3F4F6;
            color: #6B7280;
            font-size: 13px;
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }

        .role-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .role-admin { background: #F3E8FF; color: #7C3AED; }
        .role-patient { background: #DBEAFE; color: #1E40AF; }

        @media (max-width: 1200px) {
            .stats-grid-small { grid-template-columns: repeat(3, 1fr); }
            .filter-search-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .stats-grid-small { grid-template-columns: 1fr; }
        }
    </style>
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
            <a href="bookings.php" class="nav-item">
                <i class="fas fa-calendar-check"></i>
                <span>Bookings</span>
            </a>
            <a href="doctors.php" class="nav-item">
                <i class="fas fa-user-md"></i>
                <span>Dokter</span>
            </a>
            <a href="users.php" class="nav-item active">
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
                <h1>Manage Users</h1>
                <p>Kelola data pengguna sistem</p>
            </div>
            <button class="btn-primary" onclick="showModal()">
                <i class="fas fa-plus"></i> Tambah User
            </button>
        </div>

        <?php if(isset($success)): ?>
        <div class="alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
        <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid-small">
            <div class="stat-card-small blue">
                <div class="stat-icon-small">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info-small">
                    <h4><?php echo $stats['total_patients']; ?></h4>
                    <p>Total Pasien</p>
                </div>
            </div>
            
            <div class="stat-card-small purple">
                <div class="stat-icon-small">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info-small">
                    <h4><?php echo $stats['total_admins']; ?></h4>
                    <p>Total Admin</p>
                </div>
            </div>
            
            <div class="stat-card-small green">
                <div class="stat-icon-small">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-info-small">
                    <h4><?php echo $stats['verified_users']; ?></h4>
                    <p>Verified Users</p>
                </div>
            </div>
        </div>

        <!-- Filter & Search -->
        <div class="filter-search-section">
            <form method="GET" action="">
                <div class="filter-search-grid">
                    <div class="search-box-admin">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Cari nama atau email..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <select name="role_filter" class="filter-select-admin" onchange="this.form.submit()">
                        <option value="">Semua Role</option>
                        <option value="patient" <?php echo $role_filter === 'patient' ? 'selected' : ''; ?>>Patient</option>
                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                    
                    <?php if(!empty($role_filter) || !empty($search)): ?>
                        <a href="users.php" class="btn-reset-admin">
                            <i class="fas fa-times"></i> Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
            <p class="results-count"><?php echo $total_users; ?> users ditemukan</p>
        </div>

        <!-- Users Table -->
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Terdaftar</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($users, 0);
                    while($user = mysqli_fetch_assoc($users)): 
                    ?>
                    <tr>
                        <td>#<?php echo $user['id']; ?></td>
                        <td>
                            <div class="user-cell">
                                <div class="user-avatar-small">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </div>
                                <span><?php echo htmlspecialchars($user['name']); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                        <td>
                            <span class="role-badge <?php echo $user['role'] === 'admin' ? 'role-admin' : 'role-patient'; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if($user['is_verified']): ?>
                                <span class="status-badge status-confirmed">
                                    <i class="fas fa-check-circle"></i> Verified
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-pending">
                                    <i class="fas fa-clock"></i> Unverified
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="?action=edit&id=<?php echo $user['id']; ?>" 
                                   class="btn-action edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if($user['id'] != $_SESSION['user_id']): ?>
                                <a href="?action=delete&id=<?php echo $user['id']; ?>" 
                                   class="btn-action delete" 
                                   onclick="return confirm('Hapus user ini?')" title="Hapus">
                                    <i class="fas fa-trash"></i>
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

    <!-- Modal Add/Edit User -->
    <div id="userModal" class="modal" style="<?php echo $edit_user ? 'display: flex;' : ''; ?>">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2><?php echo $edit_user ? 'Edit User' : 'Tambah User'; ?></h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="">
                    <?php if($edit_user): ?>
                        <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nama Lengkap *</label>
                            <input type="text" name="name" required 
                                   value="<?php echo $edit_user ? htmlspecialchars($edit_user['name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required 
                                   value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" name="phone" 
                                   value="<?php echo $edit_user ? htmlspecialchars($edit_user['phone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Role *</label>
                            <select name="role" required>
                                <option value="patient" <?php echo ($edit_user && $edit_user['role'] === 'patient') ? 'selected' : ''; ?>>Patient</option>
                                <option value="admin" <?php echo ($edit_user && $edit_user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Tanggal Lahir</label>
                            <input type="date" name="date_of_birth" 
                                   value="<?php echo $edit_user ? $edit_user['date_of_birth'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Jenis Kelamin</label>
                            <select name="gender">
                                <option value="">Pilih...</option>
                                <option value="male" <?php echo ($edit_user && $edit_user['gender'] === 'male') ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="female" <?php echo ($edit_user && $edit_user['gender'] === 'female') ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="address" rows="3"><?php echo $edit_user ? htmlspecialchars($edit_user['address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Password <?php echo $edit_user ? '(Kosongkan jika tidak ingin mengubah)' : '*'; ?></label>
                        <input type="password" name="password" <?php echo $edit_user ? '' : 'required'; ?>>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeModal()">Batal</button>
                        <button type="submit" class="btn-confirm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showModal() {
            document.getElementById('userModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('userModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('userModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>

</body>
</html>