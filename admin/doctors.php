<?php
/**
 * Admin Doctors Management
 * File: admin/doctors.php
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

// Handle Add/Edit Doctor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $specialization = mysqli_real_escape_string($conn, $_POST['specialization']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $experience = mysqli_real_escape_string($conn, $_POST['experience']);
    $fee = mysqli_real_escape_string($conn, $_POST['fee']);
    $education = mysqli_real_escape_string($conn, $_POST['education']);
    $about = mysqli_real_escape_string($conn, $_POST['about']);
    $image = mysqli_real_escape_string($conn, $_POST['image']);
    $available_days = isset($_POST['available_days']) ? implode(',', $_POST['available_days']) : '';
    
    if(isset($_POST['doctor_id']) && !empty($_POST['doctor_id'])) {
        // Update
        $doctor_id = mysqli_real_escape_string($conn, $_POST['doctor_id']);
        $query = "UPDATE doctors SET 
                  name='$name', specialization='$specialization', email='$email', phone='$phone',
                  experience='$experience', fee='$fee', education='$education', about='$about',
                  image='$image', available_days='$available_days'
                  WHERE id='$doctor_id'";
        mysqli_query($conn, $query);
        $success = "Dokter berhasil diupdate!";
    } else {
        // Insert
        $query = "INSERT INTO doctors (name, specialization, email, phone, experience, fee, education, about, image, available_days, is_active)
                  VALUES ('$name', '$specialization', '$email', '$phone', '$experience', '$fee', '$education', '$about', '$image', '$available_days', TRUE)";
        mysqli_query($conn, $query);
        $success = "Dokter berhasil ditambahkan!";
    }
}

// Handle Delete
if(isset($_GET['action']) && $_GET['action'] === 'delete') {
    $doctor_id = mysqli_real_escape_string($conn, $_GET['id']);
    mysqli_query($conn, "UPDATE doctors SET is_active=FALSE WHERE id='$doctor_id'");
    $success = "Dokter berhasil dihapus!";
}

// Get doctors
$doctors = mysqli_query($conn, "SELECT * FROM doctors WHERE is_active=TRUE ORDER BY name ASC");

// Get doctor for edit
$edit_doctor = null;
if(isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $doctor_id = mysqli_real_escape_string($conn, $_GET['id']);
    $edit_doctor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM doctors WHERE id='$doctor_id'"));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors - Admin</title>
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
            <a href="bookings.php" class="nav-item">
                <i class="fas fa-calendar-check"></i>
                <span>Bookings</span>
            </a>
            <a href="doctors.php" class="nav-item active">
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
                <h1>Manage Dokter</h1>
                <p>Kelola data dokter</p>
            </div>
            <button class="btn-primary" onclick="showModal()">
                <i class="fas fa-plus"></i> Tambah Dokter
            </button>
        </div>

        <?php if(isset($success)): ?>
        <div class="alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Doctors Grid -->
        <div class="doctors-admin-grid">
            <?php while($doctor = mysqli_fetch_assoc($doctors)): ?>
            <div class="doctor-admin-card">
                <div class="doctor-admin-header">
                    <div class="doctor-avatar-large">
                        <?php 
                        $names = explode(' ', $doctor['name']);
                        $initials = '';
                        foreach ($names as $name) {
                            if (strlen($name) > 2) {
                                $initials .= strtoupper(substr($name, 0, 1));
                            }
                        }
                        echo substr($initials, 0, 2);
                        ?>
                    </div>
                    <div>
                        <h3><?php echo htmlspecialchars($doctor['name']); ?></h3>
                        <p class="specialty"><?php echo htmlspecialchars($doctor['specialization']); ?></p>
                    </div>
                </div>
                
                <div class="doctor-details-admin">
                    <div class="detail-row">
                        <i class="fas fa-star"></i>
                        <span>Rating: <?php echo $doctor['rating']; ?> (<?php echo $doctor['review_count']; ?> reviews)</span>
                    </div>
                    <div class="detail-row">
                        <i class="fas fa-users"></i>
                        <span><?php echo $doctor['patients']; ?>+ pasien</span>
                    </div>
                    <div class="detail-row">
                        <i class="fas fa-briefcase"></i>
                        <span><?php echo $doctor['experience']; ?> tahun pengalaman</span>
                    </div>
                    <div class="detail-row">
                        <i class="fas fa-money-bill"></i>
                        <span>Rp <?php echo number_format($doctor['fee'], 0, ',', '.'); ?></span>
                    </div>
                </div>
                
                <div class="card-actions">
                    <a href="?action=edit&id=<?php echo $doctor['id']; ?>" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="?action=delete&id=<?php echo $doctor['id']; ?>" 
                       class="btn-delete" 
                       onclick="return confirm('Hapus dokter ini?')">
                        <i class="fas fa-trash"></i> Hapus
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

    </div>

    <!-- Modal Add/Edit Doctor -->
    <div id="doctorModal" class="modal" style="<?php echo $edit_doctor ? 'display: flex;' : ''; ?>">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2><?php echo $edit_doctor ? 'Edit Dokter' : 'Tambah Dokter'; ?></h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="">
                    <?php if($edit_doctor): ?>
                        <input type="hidden" name="doctor_id" value="<?php echo $edit_doctor['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nama Lengkap *</label>
                            <input type="text" name="name" required 
                                   value="<?php echo $edit_doctor ? htmlspecialchars($edit_doctor['name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Spesialisasi *</label>
                            <input type="text" name="specialization" required 
                                   value="<?php echo $edit_doctor ? htmlspecialchars($edit_doctor['specialization']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required 
                                   value="<?php echo $edit_doctor ? htmlspecialchars($edit_doctor['email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Telepon *</label>
                            <input type="text" name="phone" required 
                                   value="<?php echo $edit_doctor ? htmlspecialchars($edit_doctor['phone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Pengalaman (tahun) *</label>
                            <input type="number" name="experience" required 
                                   value="<?php echo $edit_doctor ? $edit_doctor['experience'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Biaya Konsultasi (Rp) *</label>
                            <input type="number" name="fee" required 
                                   value="<?php echo $edit_doctor ? $edit_doctor['fee'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>URL Foto</label>
                        <input type="text" name="image" placeholder="https://..." 
                               value="<?php echo $edit_doctor ? htmlspecialchars($edit_doctor['image']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Pendidikan</label>
                        <textarea name="education" rows="3"><?php echo $edit_doctor ? htmlspecialchars($edit_doctor['education']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Tentang Dokter</label>
                        <textarea name="about" rows="4"><?php echo $edit_doctor ? htmlspecialchars($edit_doctor['about']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Hari Praktik</label>
                        <div class="checkbox-group">
                            <?php 
                            $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                            $selected_days = $edit_doctor ? explode(',', $edit_doctor['available_days']) : [];
                            foreach($days as $day): 
                            ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="available_days[]" value="<?php echo $day; ?>"
                                           <?php echo in_array($day, $selected_days) ? 'checked' : ''; ?>>
                                    <?php echo $day; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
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
            document.getElementById('doctorModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('doctorModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('doctorModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>

</body>
</html>