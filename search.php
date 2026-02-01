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
// HANDLE NIC SEARCH
// ======================
$search_result = null;
$search_error = '';
$search_query = '';
$has_search = false;
$record_status = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['nic_search'])) {
    $search_query = trim($_GET['nic_search']);
    $has_search = true;
    
    if (!empty($search_query)) {
        // Search by NIC number or full name
        $sql = "SELECT * FROM nic_records WHERE nic_number = ? OR LOWER(full_name) LIKE LOWER(?) ORDER BY date_created DESC";
        $stmt = $conn->prepare($sql);
        $search_param = "%" . $search_query . "%";
        $stmt->bind_param("ss", $search_query, $search_param);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $search_result = $result->fetch_assoc();
            $record_status = strtolower($search_result['status'] ?? 'pending');
        } else {
            $search_error = "No NIC card found with the provided information.";
        }
        
        $stmt->close();
    } else {
        $search_error = "Please enter NIC number or name to search.";
    }
}

// Get total users count for display
$total_users = $conn->query("SELECT COUNT(*) as total FROM nic_records")->fetch_assoc()['total'] ?? 0;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NIC Card Search System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== CSS RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #1e40af;
            --secondary-color: #3b82f6;
            --accent-color: #2563eb;
            --light-blue: #dbeafe;
            --dark-blue: #1e3a8a;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --medium-gray: #e2e8f0;
            --dark-gray: #64748b;
            --text-dark: #1e293b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* ===== HEADER STYLES ===== */
        .header {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--medium-gray);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color), var(--secondary-color));
        }

        .header-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark-blue);
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .header-title i {
            color: var(--accent-color);
            font-size: 2.2rem;
        }

        .header-subtitle {
            color: var(--dark-gray);
            font-size: 1.125rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.7;
        }

        /* ===== STATS CARD ===== */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stats-card {
            background: linear-gradient(135deg, var(--primary-color), var(--dark-blue));
            color: var(--white);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 1.25rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .stats-icon {
            font-size: 2.5rem;
            opacity: 0.8;
            position: relative;
            z-index: 1;
        }

        .stats-content {
            position: relative;
            z-index: 1;
        }

        .stats-number {
            font-size: 2.25rem;
            font-weight: 800;
            margin-bottom: 0.25rem;
        }

        .stats-label {
            font-size: 0.875rem;
            opacity: 0.9;
            font-weight: 500;
        }

        /* ===== SEARCH SECTION ===== */
        .search-section {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--medium-gray);
        }

        .section-title {
            color: var(--dark-blue);
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-title i {
            color: var(--accent-color);
        }

        .search-form {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .search-input-container {
            flex: 1;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid var(--medium-gray);
            border-radius: var(--radius-lg);
            font-size: 1rem;
            font-weight: 500;
            background: var(--light-gray);
            transition: var(--transition);
            color: var(--text-dark);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--dark-gray);
            font-size: 1.1rem;
        }

        .search-button {
            padding: 1rem 2.5rem;
            background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));
            color: var(--white);
            border: none;
            border-radius: var(--radius-lg);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: var(--shadow-md);
        }

        .search-button:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .search-button:active {
            transform: translateY(0);
        }

        .search-note {
            color: var(--dark-gray);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            background: var(--light-blue);
            border-radius: var(--radius-md);
            border-left: 4px solid var(--accent-color);
        }

        /* ===== MESSAGES ===== */
        .message {
            padding: 1.25rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideDown 0.4s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-left: 4px solid var(--danger);
        }

        .message-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border: 1px solid #34d399;
            border-left: 4px solid var(--success);
        }

        .message-warning {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
            border: 1px solid #fbbf24;
            border-left: 4px solid var(--warning);
        }

        .message-error i {
            color: var(--danger);
        }

        .message-success i {
            color: var(--success);
        }

        .message-warning i {
            color: var(--warning);
        }

        /* ===== RESULTS SECTION ===== */
        .results-section {
            display: <?php echo $search_result && $record_status !== 'rejected' ? 'block' : 'none'; ?>;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ===== STATUS MESSAGES ===== */
        .status-message {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 3rem;
            text-align: center;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--medium-gray);
            margin-bottom: 2rem;
            animation: fadeIn 0.6s ease-out;
        }

        .status-icon {
            font-size: 5rem;
            margin-bottom: 1.5rem;
        }

        .status-title {
            font-size: 2rem;
            color: var(--dark-blue);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .status-text {
            color: var(--dark-gray);
            font-size: 1.125rem;
            line-height: 1.7;
            max-width: 600px;
            margin: 0 auto 2rem;
        }

        .status-pending .status-icon {
            color: var(--warning);
        }

        .status-rejected .status-icon {
            color: var(--danger);
        }

        /* ===== NIC CARD ===== */
        .nic-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            margin-bottom: 2rem;
            border: 1px solid var(--medium-gray);
        }

        .card-header {
            background: linear-gradient(135deg, var(--dark-blue), var(--primary-color));
            color: var(--white);
            padding: 2.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><path d="M0,0 L100,100 M100,0 L0,100" stroke="white" stroke-width="0.5" opacity="0.1"/></svg>');
        }

        .card-title {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .card-subtitle {
            font-size: 1.125rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .card-body {
            padding: 2.5rem;
        }

        /* ===== INFO GRID ===== */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-section {
            background: var(--light-gray);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            border: 1px solid var(--medium-gray);
            transition: var(--transition);
        }

        .info-section:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .section-header {
            color: var(--dark-blue);
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--light-blue);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-header i {
            color: var(--accent-color);
        }

        .info-list {
            list-style: none;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.875rem 0;
            border-bottom: 1px solid var(--medium-gray);
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--dark-gray);
            font-weight: 500;
            font-size: 0.9375rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-label i {
            color: var(--accent-color);
            width: 1.25rem;
        }

        .info-value {
            color: var(--text-dark);
            font-weight: 600;
            text-align: right;
            max-width: 60%;
            word-break: break-word;
        }

        /* ===== PHOTO SECTION ===== */
        .photo-section {
            background: var(--light-gray);
            border-radius: var(--radius-lg);
            padding: 2rem;
            text-align: center;
            border: 1px solid var(--medium-gray);
            margin-bottom: 2rem;
        }

        .photo-title {
            color: var(--dark-blue);
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }

        .photo-frame {
            width: 250px;
            height: 300px;
            margin: 0 auto 1.5rem;
            border: 3px solid var(--accent-color);
            border-radius: var(--radius-lg);
            overflow: hidden;
            background: var(--white);
            box-shadow: var(--shadow-md);
            position: relative;
        }

        .photo-frame::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border: 1px solid rgba(255, 255, 255, 0.3);
            pointer-events: none;
            border-radius: calc(var(--radius-lg) - 3px);
        }

        .photo-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: var(--dark-gray);
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        }

        .photo-placeholder i {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* ===== ADDITIONAL INFO ===== */
        .additional-info {
            background: var(--light-blue);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid var(--medium-gray);
        }

        .additional-title {
            color: var(--dark-blue);
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .additional-content {
            color: var(--text-dark);
            line-height: 1.8;
            padding: 1rem;
            background: var(--white);
            border-radius: var(--radius-md);
            border-left: 4px solid var(--accent-color);
        }

        /* ===== ACTION BUTTONS ===== */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            padding-top: 2rem;
            border-top: 2px solid var(--medium-gray);
        }

        .btn {
            padding: 0.875rem 2rem;
            border-radius: var(--radius-lg);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border: none;
            box-shadow: var(--shadow-md);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));
            color: var(--white);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: var(--white);
            color: var(--accent-color);
            border: 2px solid var(--accent-color);
        }

        .btn-secondary:hover {
            background: var(--light-blue);
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        /* ===== FOOTER ===== */
        .footer {
            text-align: center;
            padding: 2rem;
            color: var(--dark-gray);
            margin-top: 3rem;
            border-top: 1px solid var(--medium-gray);
        }

        .footer-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 1.5rem;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .footer-link {
            color: var(--dark-gray);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .footer-link:hover {
            color: var(--accent-color);
        }

        .copyright {
            font-size: 0.875rem;
            opacity: 0.8;
        }

        /* ===== BADGES ===== */
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-left: 0.5rem;
        }

        .badge-citizen {
            background: var(--light-blue);
            color: var(--dark-blue);
        }

        .badge-immigrant {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-status {
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
        }

        .badge-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .badge-approved {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .badge-rejected {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* ===== LOADING ===== */
        .loading {
            display: none;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            padding: 3rem;
            text-align: center;
        }

        .loading.active {
            display: flex;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid var(--light-gray);
            border-top: 3px solid var(--accent-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 1024px) {
            .container {
                padding: 0 1rem;
            }
            
            .header {
                padding: 2rem;
            }
            
            .header-title {
                font-size: 2rem;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-button {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .header {
                padding: 1.5rem;
            }
            
            .header-title {
                font-size: 1.75rem;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .search-section,
            .card-body {
                padding: 1.5rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .footer-links {
                flex-direction: column;
                gap: 1rem;
            }
        }

        @media (max-width: 480px) {
            .header-title {
                font-size: 1.5rem;
            }
            
            .photo-frame {
                width: 200px;
                height: 250px;
            }
            
            .info-item {
                flex-direction: column;
                gap: 0.25rem;
            }
            
            .info-value {
                text-align: left;
                max-width: 100%;
            }
        }

        /* ===== PRINT STYLES ===== */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .header,
            .stats-container,
            .search-section,
            .footer,
            .action-buttons {
                display: none;
            }
            
            .nic-card {
                box-shadow: none;
                border: none;
                margin: 0;
            }
            
            .card-header {
                background: #1e40af !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <header class="header">
            <h1 class="header-title">
                <i class="fas fa-id-card"></i>
                National ID Card Search System
            </h1>
            <p class="header-subtitle">
                Search and verify National Identification Card information in the secure government database
            </p>
        </header>

        <!-- Stats -->
      

        <!-- Search Section -->
        <section class="search-section">
            <h2 class="section-title">
                <i class="fas fa-search"></i>
                Search NIC Database
            </h2>
            <form method="GET" action="" id="searchForm">
                <div class="search-form">
                    <div class="search-input-container">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" 
                               name="nic_search" 
                               class="search-input" 
                               placeholder="Enter NIC Number or Full Name"
                               value="<?php echo htmlspecialchars($search_query); ?>"
                               required
                               autofocus>
                    </div>
                    <button type="submit" class="search-button">
                        <i class="fas fa-search"></i>
                        Search NIC
                    </button>
                </div>                   
            </form>
        </section>

        <!-- Loading Indicator -->
        <div class="loading" id="loadingIndicator">
            <div class="spinner"></div>
            <p>Searching NIC database...</p>
        </div>

        <!-- Error Message -->
        <?php if($search_error && $has_search): ?>
            <div class="message message-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo $search_error; ?></span>
            </div>
        <?php endif; ?>

        <!-- Status Based Messages -->
        <?php if($search_result): ?>
            <?php if($record_status == 'rejected'): ?>
                <!-- REJECTED Status - Show Empty/Rejection Message -->
                <div class="status-message status-rejected">
                    <div class="status-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h2 class="status-title">Application Rejected</h2>
                    <p class="status-text">
                       Codsiga NIC waa la diiday. Faahfaahin lama heli karo. 
                       Fadlan la xiriir Hay’adda Aqoonsiga Qaranka (NIRA)
                    </p>
                    <div class="action-buttons">
                        <button onclick="clearSearch()" class="btn btn-secondary">
                            <i class="fas fa-search"></i>
                            New Search
                        </button>
                    </div>
                </div>
            <?php elseif($record_status == 'pending'): ?>
                <!-- PENDING Status - Show Waiting Message -->
                <div class="status-message status-pending">
                    <div class="status-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h2 class="status-title">Application Pending</h2>
                    <p class="status-text">
                        This NIC application is currently under review. Please wait for approval.
                        Estimated processing time is 7-14 working days. You will be notified once the application is approved.
                    </p>
                    <div class="action-buttons">
                        <button onclick="clearSearch()" class="btn btn-secondary">
                            <i class="fas fa-search"></i>
                            New Search
                        </button>
                    </div>
                </div>
            <?php elseif($record_status == 'approved'): ?>
                <!-- APPROVED Status - Show Full Information -->
                <!-- Results Section -->
                <div class="results-section" id="resultsSection">
                    <!-- NIC Card -->
                    <div class="nic-card">
                        <!-- Card Header -->
                        <div class="card-header">
                            <h2 class="card-title">NATIONAL IDENTIFICATION CARD</h2>
                            <p class="card-subtitle">Republic of Somalia - Ministry of Interior</p>
                            <div style="margin-top: 1rem;">
                                <span class="badge badge-status badge-approved">
                                    <i class="fas fa-check-circle"></i> APPROVED
                                </span>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="card-body">
                            <!-- Information Grid -->
                            <div class="info-grid">
                                <!-- Personal Information -->
                                <div class="info-section">
                                    <h3 class="section-header">
                                        <i class="fas fa-user-circle"></i>
                                        Personal Information
                                    </h3>
                                    <ul class="info-list">
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-hashtag"></i>
                                                NIC Number
                                            </span>
                                            <span class="info-value" style="color: var(--accent-color); font-weight: 700;">
                                                <?php echo htmlspecialchars($search_result['nic_number']); ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-user"></i>
                                                Full Name
                                            </span>
                                            <span class="info-value">
                                                <?php echo htmlspecialchars($search_result['full_name']); ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-birthday-cake"></i>
                                                Date of Birth
                                            </span>
                                            <span class="info-value">
                                                <?php echo date('F j, Y', strtotime($search_result['dob'])); ?>
                                                <small style="color: var(--dark-gray); margin-left: 5px;">
                                                    (<?php echo floor((time() - strtotime($search_result['dob'])) / 31556926); ?> years)
                                                </small>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-venus-mars"></i>
                                                Gender
                                            </span>
                                            <span class="info-value">
                                                <?php echo htmlspecialchars($search_result['gender']); ?>
                                            </span>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Status Information -->
                                <div class="info-section">
                                    <h3 class="section-header">
                                        <i class="fas fa-id-badge"></i>
                                        Status Information
                                    </h3>
                                    <ul class="info-list">
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-heart"></i>
                                                Marital Status
                                            </span>
                                            <span class="info-value">
                                                <?php echo htmlspecialchars($search_result['marital_status']); ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-flag"></i>
                                                Citizenship
                                            </span>
                                            <span class="info-value">
                                                <?php 
                                                    $citizenship = $search_result['citizenship'];
                                                    echo htmlspecialchars($citizenship);
                                                    if($citizenship == 'Muwaadin') {
                                                        echo '<span class="badge badge-citizen">Citizen</span>';
                                                    } else {
                                                        echo '<span class="badge badge-immigrant">Immigrant</span>';
                                                    }
                                                ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-female"></i>
                                                Mother's Name
                                            </span>
                                            <span class="info-value">
                                                <?php echo htmlspecialchars($search_result['mother_name'] ?: 'Not Provided'); ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-briefcase"></i>
                                                Occupation
                                            </span>
                                            <span class="info-value">
                                                <?php echo htmlspecialchars($search_result['occupation'] ?: 'Not Provided'); ?>
                                            </span>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Contact Information -->
                                <div class="info-section">
                                    <h3 class="section-header">
                                        <i class="fas fa-address-book"></i>
                                        Contact Information
                                    </h3>
                                    <ul class="info-list">
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-home"></i>
                                                Address
                                            </span>
                                            <span class="info-value">
                                                <?php echo htmlspecialchars($search_result['address'] ?: 'Not Provided'); ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-phone"></i>
                                                Phone Number
                                            </span>
                                            <span class="info-value">
                                                <?php echo htmlspecialchars($search_result['phone_number'] ?: 'Not Provided'); ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-calendar-alt"></i>
                                                Date Issued
                                            </span>
                                            <span class="info-value">
                                                <?php echo date('F j, Y', strtotime($search_result['date_created'])); ?>
                                            </span>
                                        </li>
                                        <li class="info-item">
                                            <span class="info-label">
                                                <i class="fas fa-history"></i>
                                                Last Updated
                                            </span>
                                            <span class="info-value">
                                                <?php 
                                                    if($search_result['date_updated']) {
                                                        echo date('F j, Y', strtotime($search_result['date_updated']));
                                                    } else {
                                                        echo 'Never Updated';
                                                    }
                                                ?>
                                            </span>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Photo Section -->
                            <div class="photo-section">
                                <h3 class="photo-title">
                                    <i class="fas fa-camera"></i>
                                    Photo Identification
                                </h3>
                                <div class="photo-frame">
                                    <?php if($search_result['photo_path'] && file_exists($search_result['photo_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($search_result['photo_path']); ?>" 
                                             alt="NIC Photo of <?php echo htmlspecialchars($search_result['full_name']); ?>"
                                             class="photo-image"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="photo-placeholder" style="display: none;">
                                            <i class="fas fa-user-circle"></i>
                                            <span>Photo Not Available</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="photo-placeholder">
                                            <i class="fas fa-user-circle"></i>
                                            <span>No Photo Available</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Additional Information -->
                            <?php if($search_result['additional_info']): ?>
                                <div class="additional-info">
                                    <h3 class="additional-title">
                                        <i class="fas fa-info-circle"></i>
                                        Additional Information
                                    </h3>
                                    <div class="additional-content">
                                        <?php echo nl2br(htmlspecialchars($search_result['additional_info'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Action Buttons -->
                            <div class="action-buttons">
                                <button onclick="window.print()" class="btn btn-primary">
                                    <i class="fas fa-print"></i>
                                    Print NIC Card
                                </button>
                                <button onclick="clearSearch()" class="btn btn-secondary">
                                    <i class="fas fa-search"></i>
                                    New Search
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Footer -->
        <footer class="footer">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-id-card"></i>
                    <span>Somalia NIC System</span>
                </div>
                <div class="footer-links">
                    <a href="#" class="footer-link">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="#" class="footer-link">
                        <i class="fas fa-search"></i> Search
                    </a>
                    <a href="#" class="footer-link">
                        <i class="fas fa-question-circle"></i> Help
                    </a>
                    <a href="#" class="footer-link">
                        <i class="fas fa-shield-alt"></i> Privacy
                    </a>
                    <a href="#" class="footer-link">
                        <i class="fas fa-envelope"></i> Contact
                    </a>
                </div>
                <p class="copyright">
                    &copy; <?php echo date('Y'); ?> Republic of Somalia - Ministry of Interior. All rights reserved.
                </p>
            </div>
        </footer>
    </div>

    <script>
        // Form submission handler
        document.getElementById('searchForm').addEventListener('submit', function(e) {
            const searchInput = document.querySelector('input[name="nic_search"]');
            const loadingIndicator = document.getElementById('loadingIndicator');
            const resultsSection = document.getElementById('resultsSection');
            
            if (!searchInput.value.trim()) {
                e.preventDefault();
                searchInput.style.borderColor = 'var(--danger)';
                searchInput.focus();
                return false;
            }
            
            // Show loading indicator
            loadingIndicator.classList.add('active');
            resultsSection.style.display = 'none';
            
            // Hide any error messages
            const errorMessages = document.querySelectorAll('.message-error');
            errorMessages.forEach(msg => msg.style.display = 'none');
            
            // Hide status messages
            const statusMessages = document.querySelectorAll('.status-message');
            statusMessages.forEach(msg => msg.style.display = 'none');
            
            return true;
        });

        // Clear search function
        function clearSearch() {
            const searchInput = document.querySelector('input[name="nic_search"]');
            const resultsSection = document.getElementById('resultsSection');
            const loadingIndicator = document.getElementById('loadingIndicator');
            
            // Clear input
            searchInput.value = '';
            
            // Hide results and loading
            resultsSection.style.display = 'none';
            loadingIndicator.classList.remove('active');
            
            // Hide status messages
            const statusMessages = document.querySelectorAll('.status-message');
            statusMessages.forEach(msg => msg.style.display = 'none');
            
            // Focus on search input
            searchInput.focus();
            
            // Clear URL parameters
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        // Auto-hide messages after 5 seconds
        const messages = document.querySelectorAll('.message');
        messages.forEach(message => {
            setTimeout(() => {
                message.style.opacity = '0';
                message.style.transform = 'translateY(-20px)';
                setTimeout(() => {
                    if (message.parentNode) {
                        message.parentNode.removeChild(message);
                    }
                }, 300);
            }, 5000);
        });

        // Auto-focus search on page load
        window.addEventListener('load', function() {
            const searchInput = document.querySelector('input[name="nic_search"]');
            if (searchInput && !searchInput.value) {
                searchInput.focus();
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Focus search on Ctrl/Cmd + K
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const searchInput = document.querySelector('input[name="nic_search"]');
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
            }
            
            // Clear search on Escape
            if (e.key === 'Escape') {
                const searchInput = document.querySelector('input[name="nic_search"]');
                if (searchInput && searchInput.value) {
                    clearSearch();
                }
            }
        });

        // Handle page reload to maintain scroll position
      
    </script>
</body>
</html>