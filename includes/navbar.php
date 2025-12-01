<!DOCTYPE html>
<html lang="id">
<head>
    <style>
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .navbar-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand a {
            color: white;
            text-decoration: none;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: transform 0.3s ease;
        }

        .navbar-brand a:hover {
            transform: scale(1.05);
        }

        .navbar-brand i {
            font-size: 28px;
        }

        .navbar-menu {
            display: flex;
            gap: 5px;
            align-items: center;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link i {
            font-size: 16px;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.25);
            color: white;
            font-weight: 600;
        }

        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 20px;
        }

        .mobile-menu-toggle:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar-menu {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                flex-direction: column;
                padding: 10px;
                gap: 5px;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            }

            .navbar-menu.show {
                display: flex;
            }

            .nav-link {
                width: 100%;
                padding: 12px 20px;
                justify-content: flex-start;
            }

            .mobile-menu-toggle {
                display: block;
            }

            .navbar-brand a {
                font-size: 20px;
            }

            .navbar-brand i {
                font-size: 24px;
            }
        }

        @media (max-width: 480px) {
            .navbar-container {
                padding: 12px 15px;
            }

            .navbar-brand a span {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <a href="../pages/dashboard.php">
                    <i class="fas fa-heartbeat"></i>
                    <span>DocBooking</span>
                </a>
            </div>
            
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                <i class="fas fa-bars"></i>
            </button>

            <div class="navbar-menu" id="navbarMenu">
                <a href="../pages/dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="../pages/doctors/list.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'doctors') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-user-md"></i> Dokter
                </a>
                <a href="../pages/booking/my-bookings.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'booking') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i> Booking Saya
                </a>
                <a href="../pages/profile/view.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'profile') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i> Profil
                </a>
                <a href="../auth/logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('navbarMenu');
            menu.classList.toggle('show');
        }

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const navbar = document.querySelector('.navbar');
            const menu = document.getElementById('navbarMenu');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            if (!navbar.contains(event.target) && menu.classList.contains('show')) {
                menu.classList.remove('show');
            }
        });

        // Close mobile menu when window is resized to desktop
        window.addEventListener('resize', function() {
            const menu = document.getElementById('navbarMenu');
            if (window.innerWidth > 768) {
                menu.classList.remove('show');
            }
        });
    </script>
</body>
</html>