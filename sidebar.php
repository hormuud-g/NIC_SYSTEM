<?php
// sidebar.php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
$is_logged_in = isset($_SESSION['admin_id']);
$admin_username = $_SESSION['username'] ?? 'Admin';

// Determine current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== SIDEBAR STYLES ===== */
        .sidebar {
            width: 260px;
              background: linear-gradient(180deg, #2c3e50 0%, #1e3c72 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .admin-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #3498db, #2a69c2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
            font-weight: 600;
            border: 3px solid rgba(255, 255, 255, 0.2);
        }

        .admin-details h3 {
            font-size: 16px;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .admin-details p {
            font-size: 13px;
            color: #a0c8ff;
            font-weight: 400;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            margin: 0;
            flex: 1;
            overflow-y: auto;
        }

        .sidebar-menu li {
            margin: 5px 15px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            color: #c9d6ff;
            text-decoration: none;
            padding: 14px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar-menu a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border-left: 4px solid #3498db;
        }

        .sidebar-menu i {
            width: 25px;
            font-size: 18px;
            margin-right: 12px;
            text-align: center;
        }

        .logout-section {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            color: #ff6b6b;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            background: rgba(255, 107, 107, 0.1);
        }

        .logout-btn:hover {
            background: rgba(255, 107, 107, 0.2);
            color: #ff5252;
        }

        .logout-btn i {
            width: 25px;
            font-size: 18px;
            margin-right: 12px;
            text-align: center;
        }

        /* Mobile Menu Toggle */
        .menu-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            width: 40px;
            height: 40px;
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .menu-toggle {
                display: flex;
            }
            
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
                display: none;
            }
            
            .sidebar-overlay.active {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="admin-info">
                <div class="admin-avatar">
                    <?php echo strtoupper(substr($admin_username, 0, 1)); ?>
                </div>
                <div class="admin-details">
                    <h3><?php echo htmlspecialchars($admin_username); ?></h3>
                    <p>Administrator</p>
                </div>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="Update.php" class="<?php echo $current_page == 'Update.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-edit"></i>
                    <span>Add/Update User</span>
                </a>
            </li>
            <li>
                <a href="Delete.php" class="<?php echo $current_page == 'Delete.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-minus"></i>
                    <span>Delete Users</span>
                </a>
            </li>
            <li>
                <a href="generate_nationalid.php" class="<?php echo $current_page == 'generate_nationalid.php' ? 'active' : ''; ?>">
                    <i class="fas fa-id-card-alt"></i>
                    <span>Generate NIC</span>
                </a>
            </li>
             <li>
                <a href="search_card.php" class="<?php echo $current_page == 'Search_card.php' ? 'active' : ''; ?>">
                  <i class="fas fa-search"></i>
                    <span>search NIC</span>
                </a>
            </li>
        </ul>

        <div class="logout-section">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content Area -->
    <div class="main-content" id="mainContent">
        <!-- Your main content will go here -->
    </div>

    <script>
        // Mobile sidebar toggle functionality
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const mainContent = document.getElementById('mainContent');

        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('mobile-open');
            sidebarOverlay.classList.toggle('active');
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('active');
        });

        // Close sidebar when clicking on a link in mobile view
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('mobile-open');
                    sidebarOverlay.classList.remove('active');
                }
            });
        });

        // Adjust main content margin based on sidebar
        function adjustMainContent() {
            if (window.innerWidth > 768) {
                mainContent.style.marginLeft = '260px';
            } else {
                mainContent.style.marginLeft = '0';
            }
        }

        // Initial adjustment
        adjustMainContent();
        
        // Adjust on window resize
        window.addEventListener('resize', adjustMainContent);
    </script>
</body>
</html>