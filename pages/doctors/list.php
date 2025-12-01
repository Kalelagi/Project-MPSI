<?php
/**
 * Doctors List Page with Booking Modal
 * File: pages/doctors/list.php
 */

// Start session
session_start();

// Database connection
$conn = mysqli_connect('localhost', 'root', '', 'doctor_booking');
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Simple login check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit;
}

// Process booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_submit'])) {
    $user_id = $_SESSION['user_id'];
    $doctor_id = mysqli_real_escape_string($conn, $_POST['doctor_id']);
    $booking_date = mysqli_real_escape_string($conn, $_POST['booking_date']);
    $time_slot = mysqli_real_escape_string($conn, $_POST['time_slot']);
    $complaint = mysqli_real_escape_string($conn, $_POST['complaint']);
    
    if (empty($booking_date) || empty($time_slot) || empty($complaint)) {
        $error_message = 'Semua field harus diisi!';
    } else {
        // Insert booking
        $insert_query = "INSERT INTO bookings (patient_id, doctor_id, booking_date, time_slot, complaint, status, created_at) 
                       VALUES ('$user_id', '$doctor_id', '$booking_date', '$time_slot', '$complaint', 'pending', NOW())";
        
        if (mysqli_query($conn, $insert_query)) {
            $success_message = 'Booking berhasil! Mohon tunggu konfirmasi.';
        } else {
            $error_message = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$specialization = isset($_GET['specialization']) ? mysqli_real_escape_string($conn, $_GET['specialization']) : '';

// Build query
$query = "SELECT * FROM doctors WHERE is_active = TRUE";
$conditions = [];

if (!empty($search)) {
    $conditions[] = "(name LIKE '%$search%' OR specialization LIKE '%$search%')";
}

if (!empty($specialization)) {
    $conditions[] = "specialization = '$specialization'";
}

if (count($conditions) > 0) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " ORDER BY rating DESC, patients DESC";
$result = mysqli_query($conn, $query);
$total_doctors = mysqli_num_rows($result);

// Get unique specializations
$spec_query = "SELECT DISTINCT specialization FROM doctors WHERE is_active = TRUE ORDER BY specialization";
$spec_result = mysqli_query($conn, $spec_query);

// Format rupiah function
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Dokter - Project MPSI</title>
    <link rel="stylesheet" href="../../assets/css/doctors-list.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Header -->
    <div class="page-header">
        <button class="back-btn" onclick="window.location.href='../dashboard.php'">
            <i class="fas fa-arrow-left"></i>
        </button>
        <h1 class="page-title">Cari Dokter</h1>
    </div>

    <!-- Container -->
    <div class="container">
        
        <!-- Search & Filter -->
        <div class="search-filter-section">
            <form method="GET" action="">
                <div class="search-filter-grid">
                    <!-- Search Box -->
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input 
                            type="text" 
                            name="search"
                            class="search-input" 
                            placeholder="Cari nama dokter atau spesialisasi..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>

                    <!-- Specialization Filter -->
                    <select name="specialization" class="filter-select" onchange="this.form.submit()">
                        <option value="">Semua Spesialisasi</option>
                        <?php while ($spec = mysqli_fetch_assoc($spec_result)): ?>
                            <option value="<?php echo htmlspecialchars($spec['specialization']); ?>"
                                    <?php echo $specialization === $spec['specialization'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($spec['specialization']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <!-- Location Filter -->
                    <select name="location" class="filter-select">
                        <option value="">Semua Lokasi</option>
                        <option value="Jakarta">Jakarta</option>
                        <option value="Bandung">Bandung</option>
                        <option value="Surabaya">Surabaya</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Success/Error Message -->
        <?php if(isset($success_message)): ?>
            <div class="alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if(isset($error_message)): ?>
            <div class="alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Results Info -->
        <div class="results-info">
            Menampilkan <?php echo $total_doctors; ?> dokter
        </div>

        <!-- Doctors Grid -->
        <?php if ($total_doctors > 0): ?>
            <div class="doctors-grid">
                <?php while ($doctor = mysqli_fetch_assoc($result)): ?>
                    <div class="doctor-card">
                        <!-- Doctor Header -->
                        <div class="doctor-header">
                            <div class="doctor-avatar">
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
                            <div class="doctor-info">
                                <h3 class="doctor-name"><?php echo htmlspecialchars($doctor['name']); ?></h3>
                                <p class="doctor-specialty"><?php echo htmlspecialchars($doctor['specialization']); ?></p>
                                <span class="availability-badge badge-tersedia">Tersedia</span>
                            </div>
                        </div>

                        <!-- Rating -->
                        <div class="rating">
                            <i class="fas fa-star"></i>
                            <span class="rating-value"><?php echo number_format($doctor['rating'], 1); ?></span>
                            <span class="rating-count">(<?php echo $doctor['review_count']; ?> reviews)</span>
                        </div>

                        <!-- Doctor Details -->
                        <div class="doctor-details">
                            <div class="detail-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span>Jakarta Selatan</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-briefcase"></i>
                                <span>Pengalaman <?php echo $doctor['experience']; ?> tahun</span>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="card-footer">
                            <div class="consultation-info">
                                <span class="consultation-label">Konsultasi mulai</span>
                                <span class="consultation-price"><?php echo formatRupiah($doctor['fee']); ?></span>
                            </div>
                            <button class="btn-book" onclick='openModal(<?php echo json_encode($doctor); ?>)'>
                                <i class="fas fa-calendar"></i>
                                Pilih Jadwal
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <i class="fas fa-user-md"></i>
                <h3>Dokter tidak ditemukan</h3>
                <p>Coba ubah filter pencarian Anda</p>
            </div>
        <?php endif; ?>

    </div>

    <!-- Modal Booking -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Pilih Jadwal Konsultasi</h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>

            <div class="modal-body">
                <form method="POST" action="">
                    <input type="hidden" name="doctor_id" id="modalDoctorId">
                    
                    <!-- Doctor Info -->
                    <div class="doctor-modal-info">
                        <div class="doctor-avatar-small" id="modalDoctorAvatar"></div>
                        <div>
                            <h3 class="doctor-modal-name" id="modalDoctorName"></h3>
                            <p class="doctor-modal-specialty" id="modalDoctorSpecialty"></p>
                            <div class="rating-small">
                                <i class="fas fa-star"></i>
                                <span id="modalDoctorRating"></span>
                                <span class="review-count" id="modalDoctorReviews"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Date Selection -->
                    <div class="form-section">
                        <label class="form-label">
                            <i class="far fa-calendar"></i> Pilih Tanggal
                        </label>
                        <div class="date-selector">
                            <button type="button" class="date-nav" onclick="previousMonth()">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <span class="current-month" id="currentMonth"></span>
                            <button type="button" class="date-nav" onclick="nextMonth()">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                        
                        <div class="calendar" id="calendar"></div>
                        <input type="hidden" name="booking_date" id="selectedDate" required>
                    </div>

                    <!-- Time Selection -->
                    <div class="form-section">
                        <label class="form-label">
                            <i class="far fa-clock"></i> Pilih Waktu
                        </label>
                        <div class="time-slots" id="timeSlots"></div>
                        <input type="hidden" name="time_slot" id="selectedTime" required>
                    </div>

                    <!-- Status Legend -->
                    <div class="status-legend">
                        <div class="legend-item">
                            <span class="legend-dot available"></span> Tersedia
                        </div>
                        <div class="legend-item">
                            <span class="legend-dot booked"></span> Penuh
                        </div>
                        <div class="legend-item">
                            <span class="legend-dot selected"></span> Dipilih
                        </div>
                    </div>

                    <!-- Complaint -->
                    <div class="form-section">
                        <label class="form-label">Keluhan</label>
                        <textarea name="complaint" class="form-textarea" placeholder="Jelaskan keluhan Anda..." required></textarea>
                    </div>

                    <!-- Modal Footer -->
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeModal()">Batal</button>
                        <button type="submit" name="booking_submit" class="btn-confirm" id="confirmBtn" disabled>
                            Konfirmasi Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let currentDate = new Date();
        let selectedDateValue = null;
        let selectedTimeValue = null;
        let currentDoctor = null;

        // Open Modal
        function openModal(doctor) {
            currentDoctor = doctor;
            
            // Set doctor info
            document.getElementById('modalDoctorId').value = doctor.id;
            document.getElementById('modalDoctorName').textContent = doctor.name;
            document.getElementById('modalDoctorSpecialty').textContent = doctor.specialization;
            document.getElementById('modalDoctorRating').textContent = parseFloat(doctor.rating).toFixed(1);
            document.getElementById('modalDoctorReviews').textContent = '(' + doctor.review_count + ' reviews)';
            
            // Set avatar
            const names = doctor.name.split(' ');
            let initials = '';
            names.forEach(name => {
                if (name.length > 2) {
                    initials += name[0].toUpperCase();
                }
            });
            document.getElementById('modalDoctorAvatar').textContent = initials.substring(0, 2);
            
            // Render time slots
            const timeSlots = doctor.time_slots ? doctor.time_slots.split(',') : 
                ['08:00-09:00', '09:00-10:00', '10:00-11:00', '11:00-12:00', '13:00-14:00', '14:00-15:00', '15:00-16:00', '16:00-17:00'];
            
            const timeSlotsHTML = timeSlots.map(slot => 
                `<button type="button" class="time-slot" onclick="selectTime(this, '${slot.trim()}')">${slot.trim()}</button>`
            ).join('');
            document.getElementById('timeSlots').innerHTML = timeSlotsHTML;
            
            // Reset selections
            selectedDateValue = null;
            selectedTimeValue = null;
            document.getElementById('selectedDate').value = '';
            document.getElementById('selectedTime').value = '';
            document.getElementById('confirmBtn').disabled = true;
            
            // Show modal and render calendar
            document.getElementById('bookingModal').style.display = 'flex';
            renderCalendar();
        }

        // Close Modal
        function closeModal() {
            document.getElementById('bookingModal').style.display = 'none';
        }

        // Render Calendar
        function renderCalendar() {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            
            const monthNames = ["Januari", "Februari", "Maret", "April", "Mei", "Juni",
                "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
            
            document.getElementById('currentMonth').textContent = monthNames[month] + ' ' + year;
            
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            let calendarHTML = '<div class="calendar-grid">';
            
            // Day headers
            const dayNames = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
            dayNames.forEach(day => {
                calendarHTML += `<div class="calendar-day-header">${day}</div>`;
            });
            
            // Empty cells before first day
            for (let i = 0; i < firstDay; i++) {
                calendarHTML += '<div class="calendar-day empty"></div>';
            }
            
            // Days
            for (let day = 1; day <= daysInMonth; day++) {
                const dateObj = new Date(year, month, day);
                const isPast = dateObj < today;
                const dateString = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                
                let className = 'calendar-day';
                if (isPast) className += ' past';
                if (selectedDateValue === dateString) className += ' selected';
                
                calendarHTML += `<div class="${className}" onclick="selectDate('${dateString}', this)">${day}</div>`;
            }
            
            calendarHTML += '</div>';
            document.getElementById('calendar').innerHTML = calendarHTML;
        }

        // Select Date
        function selectDate(dateString, element) {
            if (element.classList.contains('past')) return;
            
            document.querySelectorAll('.calendar-day').forEach(day => {
                day.classList.remove('selected');
            });
            element.classList.add('selected');
            
            selectedDateValue = dateString;
            document.getElementById('selectedDate').value = dateString;
            checkFormComplete();
        }

        // Select Time
        function selectTime(element, time) {
            document.querySelectorAll('.time-slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            element.classList.add('selected');
            
            selectedTimeValue = time;
            document.getElementById('selectedTime').value = time;
            checkFormComplete();
        }

        // Check if form is complete
        function checkFormComplete() {
            const confirmBtn = document.getElementById('confirmBtn');
            if (selectedDateValue && selectedTimeValue) {
                confirmBtn.disabled = false;
            } else {
                confirmBtn.disabled = true;
            }
        }

        // Month Navigation
        function previousMonth() {
            currentDate.setMonth(currentDate.getMonth() - 1);
            renderCalendar();
        }

        function nextMonth() {
            currentDate.setMonth(currentDate.getMonth() + 1);
            renderCalendar();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('bookingModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>

</body>
</html>