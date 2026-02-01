<?php
// ======================
// DATABASE CONNECTION
// ======================
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'nic_system';
$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ======================
// CREATE/UPDATE TABLES IF NEEDED
// ======================
$create_table = "CREATE TABLE IF NOT EXISTS nic_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    gender VARCHAR(10) NOT NULL,
    marital_status VARCHAR(20) NOT NULL,
    citizenship VARCHAR(20) NOT NULL,
    mother_name VARCHAR(100),
    address TEXT,
    phone_number VARCHAR(15),
    occupation VARCHAR(100),
    additional_info TEXT,
    nic_number VARCHAR(20) NOT NULL UNIQUE,
    photo_path VARCHAR(255),
    status VARCHAR(20) DEFAULT 'pending',
    remarks TEXT,
    date_created DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_updated DATETIME,
    status_updated DATETIME
)";

if (!$conn->query($create_table)) {
    die("Error creating table: " . $conn->error);
}

// Check and add missing columns if they don't exist
$check_columns = [
    'status' => "ALTER TABLE nic_records ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'pending'",
    'remarks' => "ALTER TABLE nic_records ADD COLUMN IF NOT EXISTS remarks TEXT",
    'status_updated' => "ALTER TABLE nic_records ADD COLUMN IF NOT EXISTS status_updated DATETIME"
];

foreach ($check_columns as $column => $sql) {
    $result = $conn->query("SHOW COLUMNS FROM nic_records LIKE '$column'");
    if ($result->num_rows == 0) {
        $conn->query($sql);
    }
}

session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get the admin username from the session
$admin_username = $_SESSION['username'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;

// Default tab
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

// ========================
// DASHBOARD STATISTICS
// ========================
$today = date('Y-m-d');

// Created today
$created_today = (int) $conn
    ->query("SELECT COUNT(*) FROM nic_records WHERE DATE(date_created) = '$today'")
    ->fetch_row()[0];

// Updated today
$updated_today = (int) $conn
    ->query("SELECT COUNT(*) FROM nic_records WHERE DATE(date_updated) = '$today'")
    ->fetch_row()[0];

// Fetch total users
$total_users_sql = "SELECT COUNT(*) AS total_users FROM nic_records";
$result = $conn->query($total_users_sql);
$total_users = $result ? $result->fetch_assoc()['total_users'] : 0;

// Fetch pending users (users with status = 'pending' or no photo)
$pending_users_sql = "SELECT COUNT(*) AS pending_users FROM nic_records WHERE status = 'pending' OR status IS NULL OR status = '' OR photo_path IS NULL OR photo_path = ''";
$result = $conn->query($pending_users_sql);
$pending_users = $result ? $result->fetch_assoc()['pending_users'] : 0;

// Fetch approved users
$approved_users_sql = "SELECT COUNT(*) AS approved_users FROM nic_records WHERE status = 'approved'";
$result = $conn->query($approved_users_sql);
$approved_users = $result ? $result->fetch_assoc()['approved_users'] : 0;

// Fetch rejected users
$rejected_users_sql = "SELECT COUNT(*) AS rejected_users FROM nic_records WHERE status = 'rejected'";
$result = $conn->query($rejected_users_sql);
$rejected_users = $result ? $result->fetch_assoc()['rejected_users'] : 0;

// Fetch today's registrations
$today_users_sql = "SELECT COUNT(*) AS today_users FROM nic_records WHERE DATE(date_created) = CURDATE()";
$result = $conn->query($today_users_sql);
$today_users = $result ? $result->fetch_assoc()['today_users'] : 0;

// Calculate approval rate
$approval_rate = $total_users > 0 ? round(($approved_users / $total_users) * 100, 1) : 0;

// Fetch recent activities (last 5 registrations)
$recent_activities_sql = "SELECT * FROM nic_records ORDER BY date_created DESC LIMIT 5";
$recent_activities_result = $conn->query($recent_activities_sql);

// ========================
// USER MANAGEMENT
// ========================
$search = '';
$filter = 'all';
$users = [];

// Handle search and filter
if ($current_tab === 'users') {
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
    
    $query = "SELECT * FROM nic_records WHERE 1=1";
    
    if (!empty($search)) {
        $search = $conn->real_escape_string($search);
        $query .= " AND (full_name LIKE '%$search%' OR nic_number LIKE '%$search%' OR phone_number LIKE '%$search%')";
    }
    
    if ($filter === 'pending') {
        $query .= " AND (status = 'pending' OR status IS NULL OR status = '' OR photo_path IS NULL OR photo_path = '')";
    } elseif ($filter === 'approved') {
        $query .= " AND status = 'approved'";
    } elseif ($filter === 'rejected') {
        $query .= " AND status = 'rejected'";
    }
    
    $query .= " ORDER BY date_created DESC";
    
    $users_result = $conn->query($query);
    if ($users_result) {
        $users = $users_result->fetch_all(MYSQLI_ASSOC);
    }
}

// Handle user actions (delete)
if (isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);
    $delete_query = "DELETE FROM nic_records WHERE id = $user_id";
    if ($conn->query($delete_query)) {
        $_SESSION['success_message'] = "User deleted successfully!";
        header("Location: dashboard.php?tab=users&filter=" . urlencode($filter) . "&search=" . urlencode($search));
        exit();
    } else {
        $_SESSION['error_message'] = "Error deleting user: " . $conn->error;
    }
}

// Handle status update (approve/reject)
if (isset($_POST['update_status'])) {
    $user_id = intval($_POST['user_id']);
    $status = $conn->real_escape_string($_POST['status']);
    $action = $conn->real_escape_string($_POST['action']);
    $remarks = isset($_POST['remarks']) ? $conn->real_escape_string($_POST['remarks']) : '';
    
    $update_query = "UPDATE nic_records SET 
                     status = '$status', 
                     remarks = '$remarks',
                     date_updated = NOW(),
                     status_updated = NOW()
                     WHERE id = $user_id";
    
    if ($conn->query($update_query)) {
        $_SESSION['success_message'] = "User " . $action . "d successfully!";
        
        // Get NIC number for approved users
        if ($status === 'approved') {
            $nic_result = $conn->query("SELECT nic_number FROM nic_records WHERE id = $user_id");
            if ($nic_result && $nic_row = $nic_result->fetch_assoc()) {
                $_SESSION['success_message'] .= " NIC Number: " . $nic_row['nic_number'];
            }
        }
        
        header("Location: dashboard.php?tab=users&filter=" . urlencode($filter) . "&search=" . urlencode($search));
        exit();
    } else {
        $_SESSION['error_message'] = "Error updating user status: " . $conn->error;
    }
}

// Handle bulk actions
if (isset($_POST['bulk_action'])) {
    $action = $conn->real_escape_string($_POST['bulk_action']);
    $selected_users = isset($_POST['selected_users']) ? $_POST['selected_users'] : [];
    
    if (!empty($selected_users)) {
        $user_ids = implode(",", array_map('intval', $selected_users));
        
        if ($action === 'approve') {
            $update_query = "UPDATE nic_records SET status = 'approved', date_updated = NOW(), status_updated = NOW() WHERE id IN ($user_ids)";
            $message = "Users approved successfully!";
        } elseif ($action === 'reject') {
            $update_query = "UPDATE nic_records SET status = 'rejected', date_updated = NOW(), status_updated = NOW() WHERE id IN ($user_ids)";
            $message = "Users rejected successfully!";
        } elseif ($action === 'delete') {
            $update_query = "DELETE FROM nic_records WHERE id IN ($user_ids)";
            $message = "Users deleted successfully!";
        }
        
        if (isset($update_query) && $conn->query($update_query)) {
            $_SESSION['success_message'] = $message;
            header("Location: dashboard.php?tab=users&filter=" . urlencode($filter) . "&search=" . urlencode($search));
            exit();
        } else {
            $_SESSION['error_message'] = "Error performing bulk action: " . $conn->error;
        }
    } else {
        $_SESSION['error_message'] = "Please select at least one user";
    }
}

// Handle view user request
if (isset($_GET['view_user']) && is_numeric($_GET['view_user'])) {
    $user_id = intval($_GET['view_user']);
    $user_query = "SELECT * FROM nic_records WHERE id = $user_id";
    $user_result = $conn->query($user_query);
    
    if ($user_result && $user_result->num_rows > 0) {
        $user_details = $user_result->fetch_assoc();
        // Return JSON for AJAX request
        if (isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode($user_details);
            exit();
        }
    } else {
        if (isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'User not found']);
            exit();
        }
    }
}

// Get success/error messages from session
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NIC System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
        }

        :root {
            --primary-blue: #2563eb;
            --dark-blue: #1e40af;
            --light-blue: #dbeafe;
            --success-green: #10b981;
            --warning-orange: #f59e0b;
            --danger-red: #ef4444;
            --purple: #8b5cf6;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
        }

        body {
            background-color: var(--gray-50);
            color: var(--gray-800);
            min-height: 100vh;
        }

        /* ===== LAYOUT ===== */
        .container {
            display: flex;
            min-height: 100vh;
        }

       
        .logout-section {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: auto;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.1);
            color: #ff6b6b;
            text-decoration: none;
            padding: 14px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .logout-btn:hover {
            background: rgba(255, 107, 107, 0.2);
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: 260px;
           
        }

        /* ===== TOP NAV ===== */
        .top-nav {
            background: white;
            padding: 18px 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1px;
        }

        .page-title h1 {
            color: var(--dark-blue);
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .page-title p {
            color: var(--gray-500);
            font-size: 14px;
        }

        .current-time {
            color: var(--gray-600);
            font-weight: 500;
        }

        /* ===== TABS ===== */
        .tabs-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .tabs {
            display: flex;
            background: var(--gray-50);
            border-bottom: 1px solid var(--gray-200);
        }

        .tab {
            padding: 18px 30px;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray-600);
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tab:hover {
            background: white;
            color: var(--primary-blue);
        }

        .tab.active {
            background: white;
            color: var(--primary-blue);
            font-weight: 600;
        }

        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-blue);
        }

        .tab i {
            font-size: 16px;
        }

        /* ===== TAB CONTENT ===== */
        .tab-content {
            padding: 0;
        }

        .tab-pane {
            display: none;
            animation: fadeIn 0.5s ease-out;
        }

        .tab-pane.active {
            display: block;
        }

        /* ===== DASHBOARD CONTENT ===== */
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-blue) 0%, #2a69c2 100%);
            color: white;
            padding: 35px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(37, 99, 235, 0.3);
        }

        .welcome-content h2 {
            font-size: 30px;
            margin-bottom: 12px;
            font-weight: 700;
        }

        .welcome-content p {
            font-size: 16px;
            opacity: 0.95;
            max-width: 600px;
            line-height: 1.6;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border-top: 5px solid;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card.blue { border-color: var(--primary-blue); }
        .stat-card.green { border-color: var(--success-green); }
        .stat-card.orange { border-color: var(--warning-orange); }
        .stat-card.purple { border-color: var(--purple); }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .stat-icon.blue { background: var(--primary-blue); }
        .stat-icon.green { background: var(--success-green); }
        .stat-icon.orange { background: var(--warning-orange); }
        .stat-icon.purple { background: var(--purple); }

        .stat-info h3 {
            font-size: 15px;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 800;
            color: var(--gray-800);
            line-height: 1;
            min-height: 45px;
        }

      

        .section-title {
            font-size: 20px;
            color: var(--dark-blue);
            margin-bottom: 25px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--primary-blue);
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .action-card {
            background: var(--gray-50);
            border: 2px solid var(--gray-200);
            border-radius: 12px;
            padding: 25px;
            text-decoration: none;
            color: var(--gray-700);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            min-height: 180px;
            cursor: pointer;
        }

        .action-card:hover {
            background: white;
            border-color: var(--primary-blue);
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(37, 99, 235, 0.2);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-blue), #2a69c2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            margin-bottom: 15px;
        }

        .action-card h4 {
            font-size: 16px;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--gray-800);
        }

        .action-card p {
            font-size: 13px;
            color: var(--gray-500);
            line-height: 1.4;
        }

        /* Recent Activity */
        .recent-activity {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 18px;
            border-bottom: 1px solid var(--gray-100);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 45px;
            height: 45px;
            background: var(--light-blue);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--primary-blue);
            font-size: 20px;
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 5px;
        }

        .activity-desc {
            font-size: 14px;
            color: var(--gray-600);
            margin-bottom: 5px;
        }

        .activity-time {
            font-size: 12px;
            color: var(--gray-400);
        }

        .activity-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-green);
        }

        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-orange);
        }

        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-red);
        }

        /* ===== USERS MANAGEMENT ===== */
        .users-header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        }

        .users-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 300px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 45px;
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 10px 20px;
            background: var(--gray-100);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray-600);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-tab:hover {
            background: var(--gray-200);
        }

        .filter-tab.active {
            background: var(--primary-blue);
            color: white;
        }

        .add-user-btn {
            background: var(--success-green);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .add-user-btn:hover {
            background: #0da271;
            transform: translateY(-2px);
        }

        /* Bulk Actions */
        .bulk-actions {
            display: none;
            gap: 10px;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--gray-50);
            border-radius: 10px;
            align-items: center;
        }

        .bulk-select {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .bulk-select input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }

        .bulk-buttons {
            display: flex;
            gap: 10px;
        }

        .bulk-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .bulk-approve {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-green);
        }

        .bulk-approve:hover {
            background: var(--success-green);
            color: white;
        }

        .bulk-reject {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-red);
        }

        .bulk-reject:hover {
            background: var(--danger-red);
            color: white;
        }

        .bulk-delete {
            background: rgba(107, 114, 128, 0.1);
            color: var(--gray-600);
        }

        .bulk-delete:hover {
            background: var(--gray-600);
            color: white;
        }

        /* Users Table */
        .users-table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
        }

        .users-table th {
            background: var(--gray-50);
            padding: 18px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--gray-700);
            border-bottom: 2px solid var(--gray-200);
            white-space: nowrap;
        }

        .users-table td {
            padding: 16px 20px;
            border-bottom: 1px solid var(--gray-100);
            vertical-align: middle;
        }

        .users-table tr:hover {
            background: var(--gray-50);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--light-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-blue);
            font-weight: 600;
            font-size: 16px;
            flex-shrink: 0;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-details h4 {
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--gray-800);
        }

        .user-details p {
            font-size: 13px;
            color: var(--gray-500);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-orange);
        }

        .status-approved {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-green);
        }

        .status-rejected {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-red);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .view-btn {
            background: var(--light-blue);
            color: var(--primary-blue);
        }

        .view-btn:hover {
            background: var(--primary-blue);
            color: white;
        }

        .approve-btn {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-green);
        }

        .approve-btn:hover {
            background: var(--success-green);
            color: white;
        }

        .reject-btn {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-red);
        }

        .reject-btn:hover {
            background: var(--danger-red);
            color: white;
        }

        .delete-btn {
            background: rgba(107, 114, 128, 0.1);
            color: var(--gray-600);
        }

        .delete-btn:hover {
            background: var(--gray-600);
            color: white;
        }

        /* ===== MODALS ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.3s ease-out;
        }

        .modal-header {
            padding: 25px 30px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 20px;
            color: var(--gray-800);
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--gray-400);
            transition: color 0.3s ease;
        }

        .close-btn:hover {
            color: var(--danger-red);
        }

        .modal-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--gray-700);
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--gray-200);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid var(--gray-200);
            display: flex;
            justify-content: flex-end;
            gap: 15px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-secondary {
            background: var(--gray-200);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-300);
        }

        .btn-success {
            background: var(--success-green);
            color: white;
        }

        .btn-success:hover {
            background: #0da271;
        }

        .btn-danger {
            background: var(--danger-red);
            color: white;
        }

        .btn-danger:hover {
            background: #d63031;
        }

        /* ===== MESSAGES ===== */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease-out;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border-left: 4px solid var(--success-green);
            color: #065f46;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid var(--danger-red);
            color: #991b1b;
        }

        .alert i {
            font-size: 18px;
        }

        /* ===== FOOTER ===== */
        .footer {
            text-align: center;
            padding: 20px;
            color: var(--gray-500);
            font-size: 14px;
            border-top: 1px solid var(--gray-200);
            margin-top: 30px;
        }

        /* ===== MOBILE MENU TOGGLE ===== */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: var(--primary-blue);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 20px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes modalSlideIn {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* ===== RESPONSIVE DESIGN ===== */
      

        /* ===== UTILITY CLASSES ===== */
        .text-center { text-align: center; }
        .text-success { color: var(--success-green); }
        .text-warning { color: var(--warning-orange); }
        .text-danger { color: var(--danger-red); }
        .text-primary { color: var(--primary-blue); }
        .text-muted { color: var(--gray-500); }
        .mb-20 { margin-bottom: 20px; }
    </style>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i>
    </button>
<?php require_once 'sidebar.php'; ?>
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navigation -->
        <div class="top-nav">
            <div class="page-title">
                <h1>Admin Dashboard</h1>
                <p>Welcome to the NIC System Control Panel</p>
            </div>
            <div class="current-time" id="currentTime">
                <!-- Time will be updated by JavaScript -->
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error_message): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <!-- Tabs Navigation -->
        <div class="tabs-container">
            <div class="tabs">
                <div class="tab <?php echo $current_tab == 'dashboard' ? 'active' : ''; ?>" data-tab="dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </div>
                <div class="tab <?php echo $current_tab == 'users' ? 'active' : ''; ?>" data-tab="users">
                    <i class="fas fa-users"></i>
                    Manage Users
                </div>
            </div>
            
            <div class="tab-content">
                <!-- Dashboard Tab -->
                <div class="tab-pane <?php echo $current_tab == 'dashboard' ? 'active' : ''; ?>" id="dashboard-tab">
                    <!-- Welcome Banner -->
                    <div class="welcome-banner">
                        <div class="welcome-content">
                            <h2>Welcome back, <?php echo htmlspecialchars($admin_username); ?>! 👋</h2>
                            <p>You're currently managing <?php echo $total_users; ?> users. <?php echo $pending_users; ?> users are pending approval.</p>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="stats-grid">
                        <div class="stat-card blue">
                            <div class="stat-header">
                                <div class="stat-info">
                                    <h3>Total Users</h3>
                                    <div class="stat-value"><?php echo $total_users; ?></div>
                                </div>
                                <div class="stat-icon blue">
                                    <i class="fas fa-user-friends"></i>
                                </div>
                            </div>
                            <div class="stat-details">
                                <span class="text-primary"><?php echo $today_users; ?> new today</span>
                            </div>
                        </div>

                        <div class="stat-card green">
                            <div class="stat-header">
                                <div class="stat-info">
                                    <h3>Approved Users</h3>
                                    <div class="stat-value"><?php echo $approved_users; ?></div>
                                </div>
                                <div class="stat-icon green">
                                    <i class="fas fa-user-check"></i>
                                </div>
                            </div>
                            <div class="stat-details">
                                <span class="text-success"><?php echo $approval_rate; ?>% approval rate</span>
                            </div>
                        </div>

                        <div class="stat-card orange">
                            <div class="stat-header">
                                <div class="stat-info">
                                    <h3>Pending Users</h3>
                                    <div class="stat-value"><?php echo $pending_users; ?></div>
                                </div>
                                <div class="stat-icon orange">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div class="stat-details">
                                <a href="dashboard.php?tab=users&filter=pending" class="text-warning">
                                    <i class="fas fa-exclamation-circle"></i> Review now
                                </a>
                            </div>
                        </div>

                        <div class="stat-card purple">
                            <div class="stat-header">
                                <div class="stat-info">
                                    <h3>Rejected Users</h3>
                                    <div class="stat-value"><?php echo $rejected_users; ?></div>
                                </div>
                                <div class="stat-icon purple">
                                    <i class="fas fa-user-slash"></i>
                                </div>
                            </div>
                            <div class="stat-details">
                                <span class="text-muted"><?php echo $rejected_users; ?> users rejected</span>
                            </div>
                        </div>
                    </div>

                    

                    <!-- Recent Activity -->
                    <div class="recent-activity">
                        <h3 class="section-title">
                            <i class="fas fa-history"></i> Recent User Registrations
                        </h3>
                        <ul class="activity-list">
                            <?php if ($recent_activities_result && $recent_activities_result->num_rows > 0): ?>
                                <?php while($activity = $recent_activities_result->fetch_assoc()): ?>
                                    <?php 
                                        $status = $activity['status'] ?? 'pending';
                                        $status_class = $status === 'approved' ? 'badge-success' : 
                                                       ($status === 'rejected' ? 'badge-danger' : 'badge-warning');
                                        $status_text = ucfirst($status);
                                    ?>
                                    <li class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-user-plus"></i>
                                        </div>
                                        <div class="activity-content">
                                            <div class="activity-title">
                                                <?php echo htmlspecialchars($activity['full_name']); ?>
                                            </div>
                                            <div class="activity-desc">
                                                ID: <?php echo htmlspecialchars($activity['nic_number']); ?>
                                            </div>
                                            <div class="activity-time">
                                                <i class="far fa-clock"></i> 
                                                <?php echo date('M d, Y - h:i A', strtotime($activity['date_created'])); ?>
                                            </div>
                                        </div>
                                        <span class="activity-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li class="activity-item text-center">
                                    <div class="activity-content">
                                        <div class="activity-title">No Recent Activities</div>
                                        <div class="activity-desc">No user registrations found</div>
                                    </div>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Users Management Tab -->
                <div class="tab-pane <?php echo $current_tab == 'users' ? 'active' : ''; ?>" id="users-tab">
                    <div class="users-header">
                        <div class="users-toolbar">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="searchInput" placeholder="Search users by name, NIC, or phone..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            
                            <div class="filter-tabs">
                                <button class="filter-tab <?php echo $filter == 'all' ? 'active' : ''; ?>" data-filter="all">
                                    <i class="fas fa-users"></i> All (<?php echo $total_users; ?>)
                                </button>
                                <button class="filter-tab <?php echo $filter == 'pending' ? 'active' : ''; ?>" data-filter="pending">
                                    <i class="fas fa-clock"></i> Pending (<?php echo $pending_users; ?>)
                                </button>
                                <button class="filter-tab <?php echo $filter == 'approved' ? 'active' : ''; ?>" data-filter="approved">
                                    <i class="fas fa-check-circle"></i> Approved (<?php echo $approved_users; ?>)
                                </button>
                                <button class="filter-tab <?php echo $filter == 'rejected' ? 'active' : ''; ?>" data-filter="rejected">
                                    <i class="fas fa-times-circle"></i> Rejected (<?php echo $rejected_users; ?>)
                                </button>
                            </div>
                            
                            <a href="Update.php" class="add-user-btn">
                                <i class="fas fa-plus"></i> Add User
                            </a>
                        </div>
                    </div>

                    <!-- Bulk Actions -->
                    <?php if(!empty($users)): ?>
                    <div class="bulk-actions" id="bulkActions">
                        <form method="POST" id="bulkForm">
                            <div class="bulk-select">
                                <input type="checkbox" id="selectAllBulk" onclick="toggleAllCheckboxes()">
                                <span id="selectedCount">0 users selected</span>
                            </div>
                            <div class="bulk-buttons">
                                <button type="button" class="bulk-btn bulk-approve" onclick="submitBulkAction('approve')">
                                    <i class="fas fa-check"></i> Approve Selected
                                </button>
                                <button type="button" class="bulk-btn bulk-reject" onclick="submitBulkAction('reject')">
                                    <i class="fas fa-times"></i> Reject Selected
                                </button>
                                <button type="button" class="bulk-btn bulk-delete" onclick="submitBulkAction('delete')">
                                    <i class="fas fa-trash"></i> Delete Selected
                                </button>
                            </div>
                            <input type="hidden" name="bulk_action" id="bulkAction">
                            <div id="selectedUsersContainer"></div>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Users Table -->
                    <div class="users-table-container">
                        <?php if(!empty($users)): ?>
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th width="50"><input type="checkbox" id="selectAll" onclick="toggleAllCheckboxes()"></th>
                                    <th>User</th>
                                    <th>NIC Number</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Registration Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <?php 
                                        $status = $user['status'] ?? 'pending';
                                        $status_class = $status === 'approved' ? 'status-approved' : 
                                                       ($status === 'rejected' ? 'status-rejected' : 'status-pending');
                                        $status_text = ucfirst($status);
                                        $initials = strtoupper(substr($user['full_name'], 0, 1));
                                    ?>
                                    <tr>
                                        <td><input type="checkbox" class="user-checkbox" value="<?php echo $user['id']; ?>" onchange="updateBulkActions()"></td>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar">
                                                    <?php if (!empty($user['photo_path']) && file_exists($user['photo_path'])): ?>
                                                        <img src="<?php echo htmlspecialchars($user['photo_path']); ?>" 
                                                             alt="<?php echo htmlspecialchars($user['full_name']); ?>"
                                                             onerror="this.style.display='none'; this.parentNode.innerHTML='<?php echo $initials; ?>';">
                                                    <?php else: ?>
                                                        <?php echo $initials; ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="user-details">
                                                    <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                                                    <p><?php echo htmlspecialchars($user['mother_name'] ?? 'No mother name'); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['nic_number']); ?></td>
                                        <td><?php echo htmlspecialchars($user['phone_number'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['date_created'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" class="action-btn view-btn" onclick="viewUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                <?php if($status === 'pending'): ?>
                                                    <button type="button" class="action-btn approve-btn" onclick="approveUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['full_name'])); ?>')">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                    <button type="button" class="action-btn reject-btn" onclick="rejectUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['full_name'])); ?>')">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="action-btn delete-btn" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['full_name'])); ?>')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                            <div style="text-align: center; padding: 60px 20px; color: var(--gray-400);">
                                <i class="fas fa-users" style="font-size: 64px; margin-bottom: 20px; opacity: 0.5;"></i>
                                <h3 style="margin-bottom: 10px; color: var(--gray-600);">No Users Found</h3>
                                <p>No users match your search criteria. Try a different search or add a new user.</p>
                                <button onclick="location.href='Update.php'" style="margin-top: 20px; padding: 12px 30px; background: var(--primary-blue); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                    <i class="fas fa-plus"></i> Add New User
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Admin Dashboard v1.0 <?php echo date('Y'); ?> • NIC System Management</p>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirm Deletion</h3>
                <button class="close-btn" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p id="deleteMessage">Are you sure you want to delete this user?</p>
                <p class="text-danger" style="margin-top: 10px;">
                    <i class="fas fa-exclamation-triangle"></i> This action cannot be undone.
                </p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <form id="deleteForm" method="POST" style="display: inline;">
                    <input type="hidden" name="user_id" id="deleteUserId">
                    <button type="submit" name="delete_user" class="btn btn-danger">Delete User</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div class="modal" id="approveModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Approve User</h3>
                <button class="close-btn" onclick="closeModal('approveModal')">&times;</button>
            </div>
            <form method="POST" id="approveForm">
                <div class="modal-body">
                    <p id="approveMessage">Are you sure you want to approve this user?</p>
                    <div class="form-group">
                        <label for="approveRemarks">Remarks (Optional):</label>
                        <textarea id="approveRemarks" name="remarks" placeholder="Add any remarks about this approval..."></textarea>
                    </div>
                    <input type="hidden" name="user_id" id="approveUserId">
                    <input type="hidden" name="status" value="approved">
                    <input type="hidden" name="action" value="approve">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('approveModal')">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-success">Approve User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal" id="rejectModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Reject User</h3>
                <button class="close-btn" onclick="closeModal('rejectModal')">&times;</button>
            </div>
            <form method="POST" id="rejectForm">
                <div class="modal-body">
                    <p id="rejectMessage">Are you sure you want to reject this user?</p>
                    <div class="form-group">
                        <label for="rejectRemarks">Reason for Rejection:</label>
                        <textarea id="rejectRemarks" name="remarks" placeholder="Please provide reason for rejection..." required></textarea>
                    </div>
                    <input type="hidden" name="user_id" id="rejectUserId">
                    <input type="hidden" name="status" value="rejected">
                    <input type="hidden" name="action" value="reject">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('rejectModal')">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-danger">Reject User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View User Modal -->
    <div class="modal" id="viewModal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h3>User Details</h3>
                <button class="close-btn" onclick="closeModal('viewModal')">&times;</button>
            </div>
            <div class="modal-body" id="userDetails">
                <!-- User details will be loaded via JavaScript -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('viewModal')">Close</button>
            </div>
        </div>
    </div>

    <script>
        // Update current time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                hour12: true 
            });
            const dateString = now.toLocaleDateString('en-US', { 
                weekday: 'short',
                month: 'short',
                day: 'numeric'
            });
            
            document.getElementById('currentTime').textContent = `${dateString} • ${timeString}`;
        }

        // Initialize time and update every minute
        updateTime();
        setInterval(updateTime, 60000);

        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const tabName = this.getAttribute('data-tab');
                
                // Update URL
                const url = new URL(window.location);
                url.searchParams.set('tab', tabName);
                window.history.pushState({}, '', url);
                
                // Switch tabs
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                document.querySelectorAll('.tab-pane').forEach(pane => {
                    pane.classList.remove('active');
                });
                document.getElementById(tabName + '-tab').classList.add('active');
            });
        });

        // Search functionality
        const searchInput = document.getElementById('searchInput');
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const searchValue = this.value;
                const filter = document.querySelector('.filter-tab.active').getAttribute('data-filter');
                window.location.href = `dashboard.php?tab=users&search=${encodeURIComponent(searchValue)}&filter=${filter}`;
            }, 500);
        });

        // Filter functionality
        document.querySelectorAll('.filter-tab').forEach(filterTab => {
            filterTab.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                const searchValue = searchInput.value;
                window.location.href = `dashboard.php?tab=users&search=${encodeURIComponent(searchValue)}&filter=${filter}`;
            });
        });

        // Modal functions
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        // Delete user
        function deleteUser(userId, userName) {
            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteMessage').textContent = `Are you sure you want to delete user "${userName}"?`;
            openModal('deleteModal');
        }

        // Approve user
        function approveUser(userId, userName) {
            document.getElementById('approveUserId').value = userId;
            document.getElementById('approveMessage').textContent = `Are you sure you want to approve user "${userName}"?`;
            document.getElementById('approveRemarks').value = '';
            openModal('approveModal');
        }

        // Reject user
        function rejectUser(userId, userName) {
            document.getElementById('rejectUserId').value = userId;
            document.getElementById('rejectMessage').textContent = `Are you sure you want to reject user "${userName}"?`;
            document.getElementById('rejectRemarks').value = '';
            openModal('rejectModal');
        }

        // View user details
        async function viewUser(userId) {
            try {
                // Show loading
                document.getElementById('userDetails').innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <div class="spinner" style="width: 40px; height: 40px; border: 4px solid var(--light-blue); border-top: 4px solid var(--primary-blue); border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 20px;"></div>
                        <p>Loading user details...</p>
                    </div>
                `;
                openModal('viewModal');
                
                // Fetch user data via AJAX
                const response = await fetch(`dashboard.php?view_user=${userId}&ajax=1`);
                const user = await response.json();
                
                if (user.error) {
                    throw new Error(user.error);
                }
                
                // Format date
                const dob = user.dob ? new Date(user.dob).toLocaleDateString() : 'Not specified';
                const dateCreated = user.date_created ? new Date(user.date_created).toLocaleString() : 'Not available';
                const dateUpdated = user.date_updated ? new Date(user.date_updated).toLocaleString() : 'Not updated';
                
                // Status badge
                let statusBadge = '';
                if (user.status === 'approved') {
                    statusBadge = '<span class="status-badge status-approved">Approved</span>';
                } else if (user.status === 'rejected') {
                    statusBadge = '<span class="status-badge status-rejected">Rejected</span>';
                } else {
                    statusBadge = '<span class="status-badge status-pending">Pending</span>';
                }
                
                // Photo display
                let photoHtml = '';
                if (user.photo_path && user.photo_path.trim() !== '') {
                    photoHtml = `
                        <div class="form-group">
                            <label>Photo:</label>
                            <div style="text-align: center;">
                                <img src="${user.photo_path}" alt="${user.full_name}" 
                                     style="max-width: 200px; max-height: 250px; border-radius: 8px; border: 2px solid var(--gray-200);"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <div style="display: none; width: 200px; height: 200px; background: var(--light-blue); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                    <i class="fas fa-user" style="font-size: 48px; color: var(--primary-blue);"></i>
                                </div>
                            </div>
                        </div>
                    `;
                }
                
                // Build user details HTML
                const userDetails = `
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <div class="form-group">
                                <label>Full Name:</label>
                                <input type="text" value="${user.full_name || 'Not specified'}" readonly>
                            </div>
                            <div class="form-group">
                                <label>NIC Number:</label>
                                <input type="text" value="${user.nic_number || 'Not assigned'}" readonly>
                            </div>
                            <div class="form-group">
                                <label>Date of Birth:</label>
                                <input type="text" value="${dob}" readonly>
                            </div>
                            <div class="form-group">
                                <label>Gender:</label>
                                <input type="text" value="${user.gender || 'Not specified'}" readonly>
                            </div>
                        </div>
                        <div>
                            <div class="form-group">
                                <label>Marital Status:</label>
                                <input type="text" value="${user.marital_status || 'Not specified'}" readonly>
                            </div>
                            <div class="form-group">
                                <label>Citizenship:</label>
                                <input type="text" value="${user.citizenship || 'Not specified'}" readonly>
                            </div>
                            <div class="form-group">
                                <label>Mother's Name:</label>
                                <input type="text" value="${user.mother_name || 'Not specified'}" readonly>
                            </div>
                            <div class="form-group">
                                <label>Status:</label>
                                <div style="padding: 8px 0;">
                                    ${statusBadge}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Address:</label>
                        <textarea readonly style="height: 80px;">${user.address || 'Not specified'}</textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Phone Number:</label>
                            <input type="text" value="${user.phone_number || 'Not specified'}" readonly>
                        </div>
                        <div class="form-group">
                            <label>Occupation:</label>
                            <input type="text" value="${user.occupation || 'Not specified'}" readonly>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Additional Information:</label>
                        <textarea readonly style="height: 80px;">${user.additional_info || 'None'}</textarea>
                    </div>
                    
                    ${photoHtml}
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Registration Date:</label>
                            <input type="text" value="${dateCreated}" readonly>
                        </div>
                        <div class="form-group">
                            <label>Last Updated:</label>
                            <input type="text" value="${dateUpdated}" readonly>
                        </div>
                    </div>
                    
                    ${user.remarks ? `
                    <div class="form-group">
                        <label>Admin Remarks:</label>
                        <textarea readonly style="height: 60px;">${user.remarks}</textarea>
                    </div>
                    ` : ''}
                    
                    <div class="form-group" style="margin-top: 20px;">
                        <label>Actions:</label>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            ${user.status !== 'approved' ? `
                            <button class="btn btn-success" onclick="approveUser(${user.id}, '${user.full_name.replace(/'/g, "\\'")}')">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            ` : ''}
                            ${user.status !== 'rejected' ? `
                            <button class="btn btn-danger" onclick="rejectUser(${user.id}, '${user.full_name.replace(/'/g, "\\'")}')">
                                <i class="fas fa-times"></i> Reject
                            </button>
                            ` : ''}
                            <button class="btn btn-secondary" onclick="deleteUser(${user.id}, '${user.full_name.replace(/'/g, "\\'")}')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `;
                
                document.getElementById('userDetails').innerHTML = userDetails;
                
            } catch (error) {
                console.error('Error fetching user details:', error);
                document.getElementById('userDetails').innerHTML = `
                    <div style="text-align: center; padding: 40px; color: var(--danger-red);">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 20px;"></i>
                        <h3>Error Loading User Details</h3>
                        <p>${error.message || 'Failed to load user information. Please try again.'}</p>
                        <button class="btn btn-primary" onclick="viewUser(${userId})" style="margin-top: 20px;">
                            <i class="fas fa-redo"></i> Retry
                        </button>
                    </div>
                `;
            }
        }

        // Bulk actions functionality
        function toggleAllCheckboxes() {
            const selectAll = document.getElementById('selectAll');
            const selectAllBulk = document.getElementById('selectAllBulk');
            const checkboxes = document.querySelectorAll('.user-checkbox');
            const isChecked = selectAll.checked;
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
            if (selectAllBulk) {
                selectAllBulk.checked = isChecked;
            }
            
            updateBulkActions();
        }

        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.user-checkbox');
            const selectedCheckboxes = Array.from(checkboxes).filter(cb => cb.checked);
            const selectedCount = selectedCheckboxes.length;
            const bulkActions = document.getElementById('bulkActions');
            const selectedCountElement = document.getElementById('selectedCount');
            const selectAll = document.getElementById('selectAll');
            const selectAllBulk = document.getElementById('selectAllBulk');
            
            // Update selected count
            if (selectedCountElement) {
                selectedCountElement.textContent = `${selectedCount} user${selectedCount !== 1 ? 's' : ''} selected`;
            }
            
            // Show/hide bulk actions
            if (bulkActions) {
                bulkActions.style.display = selectedCount > 0 ? 'flex' : 'none';
            }
            
            // Update select all checkboxes
            if (selectAll) {
                selectAll.checked = selectedCount === checkboxes.length && checkboxes.length > 0;
            }
            if (selectAllBulk) {
                selectAllBulk.checked = selectedCount === checkboxes.length && checkboxes.length > 0;
            }
            
            // Update hidden inputs for selected users
            const container = document.getElementById('selectedUsersContainer');
            if (container) {
                container.innerHTML = '';
                selectedCheckboxes.forEach(checkbox => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_users[]';
                    input.value = checkbox.value;
                    container.appendChild(input);
                });
            }
        }

        function submitBulkAction(action) {
            const selectedCheckboxes = document.querySelectorAll('.user-checkbox:checked');
            if (selectedCheckboxes.length === 0) {
                alert('Please select at least one user.');
                return;
            }
            
            let message = '';
            switch(action) {
                case 'approve':
                    message = `Are you sure you want to approve ${selectedCheckboxes.length} user(s)?`;
                    break;
                case 'reject':
                    message = `Are you sure you want to reject ${selectedCheckboxes.length} user(s)?`;
                    break;
                case 'delete':
                    message = `Are you sure you want to delete ${selectedCheckboxes.length} user(s)? This action cannot be undone.`;
                    break;
            }
            
            if (confirm(message)) {
                document.getElementById('bulkAction').value = action;
                document.getElementById('bulkForm').submit();
            }
        }

        // Close modals when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });

        
        // Handle browser back/forward buttons
        window.addEventListener('popstate', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab') || 'dashboard';
            
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            const activeTab = document.querySelector(`.tab[data-tab="${tab}"]`);
            if (activeTab) activeTab.classList.add('active');
            
            document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));
            const activePane = document.getElementById(`${tab}-tab`);
            if (activePane) activePane.classList.add('active');
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.parentNode.removeChild(alert);
                    }
                }, 500);
            });
        }, 5000);

        // Initialize bulk actions
        document.addEventListener('DOMContentLoaded', function() {
            updateBulkActions();
            
            // Set active filter tab from URL
            const urlParams = new URLSearchParams(window.location.search);
            const filter = urlParams.get('filter') || 'all';
            document.querySelectorAll('.filter-tab').forEach(tab => {
                if (tab.getAttribute('data-filter') === filter) {
                    tab.classList.add('active');
                } else {
                    tab.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>