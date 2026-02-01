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

// Create uploads directory if it doesn't exist
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

// ======================
// CREATE TABLE IF NOT EXISTS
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
    date_created DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_updated DATETIME
)";

if (!$conn->query($create_table)) {
    die("Error creating table: " . $conn->error);
}

// ======================
// HELPER FUNCTIONS
// ======================
function generateNICNumber($conn) {
    $row = $conn->query("SELECT MAX(id) AS max_id FROM nic_records")->fetch_assoc();
    $nextId = $row['max_id'] ? $row['max_id'] + 1 : 1;
    return 'SOM' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
}

function sanitizeInput($data) {
    if ($data === null) return '';
    return htmlspecialchars(strip_tags(trim($data)));
}

// ======================
// INITIALIZE VARIABLES
// ======================
$id = '';
$full_name = '';
$dob = '';
$gender = '';
$marital_status = '';
$citizenship = '';
$mother_name = '';
$address = '';
$phone_number = '';
$occupation = '';
$additional_info = '';
$photo_path = '';
$success_message = '';
$error_message = '';

// ======================
// HANDLE FORM SUBMISSION
// ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Gather POST data
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $gender = sanitizeInput($_POST['gender'] ?? '');
        $marital_status = sanitizeInput($_POST['marital_status'] ?? '');
        $citizenship = sanitizeInput($_POST['citizenship'] ?? '');
        $mother_name = sanitizeInput($_POST['mother_name'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $phone_number = sanitizeInput($_POST['phone_number'] ?? '');
        $occupation = sanitizeInput($_POST['occupation'] ?? '');
        $additional_info = sanitizeInput($_POST['additional_info'] ?? '');

        // Validate required fields
        if (empty($full_name) || empty($dob) || empty($gender) || empty($marital_status) || empty($citizenship)) {
            throw new Exception('Please fill all required fields');
        }

        // Handle photo upload
        $photo_path = '';
        if (!empty($_FILES['photo']['tmp_name']) && $_FILES['photo']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
            $file_type = mime_content_type($_FILES['photo']['tmp_name']);
            
            if (!in_array($file_type, $allowed_types)) {
                throw new Exception('Only JPG, PNG and GIF images are allowed');
            }
            
            if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                throw new Exception('Image size must be less than 5MB');
            }
            
            $target_dir = "uploads/";
            $filename = uniqid() . "_" . basename($_FILES["photo"]["name"]);
            $target_file = $target_dir . $filename;
            
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                $photo_path = $target_file;
            } else {
                throw new Exception('Failed to upload image');
            }
        }

        // Generate NIC number
        $nic_number = generateNICNumber($conn);
        $date_created = date("Y-m-d H:i:s");

        // Insert new record
        $sql = "INSERT INTO nic_records (
            full_name, dob, gender, marital_status, citizenship, mother_name,
            address, phone_number, occupation, additional_info, nic_number,
            photo_path, date_created
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssssss",
            $full_name, $dob, $gender, $marital_status, $citizenship,
            $mother_name, $address, $phone_number, $occupation,
            $additional_info, $nic_number, $photo_path, $date_created
        );
        
        if ($stmt->execute()) {
            $success_message = "Registration successful! Your NIC Number: <strong>$nic_number</strong>";
            
            // Clear form after successful submission
            $full_name = $dob = $gender = $marital_status = $citizenship = 
            $mother_name = $address = $phone_number = $occupation = $additional_info = '';
            $photo_path = '';
        } else {
            throw new Exception('Registration failed. Please try again.');
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// ======================
// GET STATISTICS
// ======================
$total_users = $conn->query("SELECT COUNT(*) as total FROM nic_records")->fetch_assoc()['total'] ?? 0;

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NIC Registration - Public Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* ===== GLOBAL STYLES ===== */
        :root {
            --primary-blue: #2563eb;
            --dark-blue: #1e40af;
            --light-blue: #dbeafe;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --medium-gray: #e2e8f0;
            --dark-gray: #64748b;
            --text-dark: #1e293b;
            --success: #10b981;
            --danger: #ef4444;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e0f2fe 0%, #dbeafe 100%);
            min-height: 100vh;
            color: var(--text-dark);
            line-height: 1.6;
        }

        /* ===== CONTAINER ===== */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* ===== HEADER ===== */
        .header {
            background: var(--white);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.1);
            text-align: center;
            border: 1px solid var(--medium-gray);
        }

        .header h1 {
            font-size: 2.2rem;
            color: var(--dark-blue);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .header p {
            color: var(--dark-gray);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* ===== STATS BANNER ===== */
        .stats-banner {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            text-align: center;
            border: 2px solid var(--primary-blue);
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.1);
        }

        .stats-banner h3 {
            font-size: 1.3rem;
            color: var(--dark-blue);
            margin-bottom: 10px;
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stats-subtitle {
            color: var(--dark-gray);
            font-size: 1rem;
        }

        /* ===== MESSAGES ===== */
        .message {
            padding: 18px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            animation: slideDown 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid transparent;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.success {
            background: #f0fdf4;
            border-color: var(--success);
            color: #065f46;
        }

        .message.error {
            background: #fef2f2;
            border-color: var(--danger);
            color: #991b1b;
        }

        /* ===== FORM CONTAINER ===== */
        .form-container {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.1);
            overflow: hidden;
            margin-bottom: 30px;
            border: 1px solid var(--medium-gray);
        }

        .form-header {
            background: linear-gradient(135deg, var(--dark-blue), var(--primary-blue));
            color: var(--white);
            padding: 25px 30px;
            text-align: center;
        }

        .form-header h2 {
            font-size: 1.8rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .form-header p {
            opacity: 0.9;
            font-size: 1rem;
        }

        .form-body {
            padding: 35px;
        }

        /* ===== FORM GRID ===== */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-blue);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: var(--primary-blue);
            width: 18px;
            text-align: center;
        }

        .form-group .required {
            color: var(--danger);
            margin-left: 2px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--medium-gray);
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            background: var(--white);
            color: var(--text-dark);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
            line-height: 1.5;
        }

        /* ===== PHOTO UPLOAD ===== */
        .photo-upload {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-input-btn {
            width: 100%;
            background: var(--light-gray);
            color: var(--text-dark);
            padding: 15px 20px;
            border-radius: 8px;
            border: 2px dashed var(--medium-gray);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.3s;
            font-size: 15px;
            font-weight: 500;
        }

        .file-input-btn:hover {
            background: var(--light-blue);
            border-color: var(--primary-blue);
        }

        .file-input-wrapper input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .photo-preview-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .photo-preview {
            width: 160px;
            height: 160px;
            border-radius: 8px;
            border: 2px solid var(--medium-gray);
            overflow: hidden;
            background: var(--light-gray);
            display: none;
        }

        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* ===== FORM FOOTER ===== */
        .form-footer {
            padding: 25px 35px;
            background: var(--light-gray);
            border-top: 1px solid var(--medium-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @media (max-width: 576px) {
            .form-footer {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }

        .form-note {
            color: var(--dark-gray);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .submit-btn {
            padding: 14px 35px;
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        /* ===== FOOTER ===== */
        .footer {
            text-align: center;
            padding: 25px 0;
            color: var(--dark-gray);
            margin-top: 30px;
            border-top: 1px solid var(--medium-gray);
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 800px;
            margin: 0 auto;
            flex-wrap: wrap;
            gap: 15px;
        }

        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                text-align: center;
            }
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-blue);
        }

        .footer-links {
            display: flex;
            gap: 20px;
        }

        @media (max-width: 480px) {
            .footer-links {
                flex-wrap: wrap;
                justify-content: center;
            }
        }

        .footer-links a {
            color: var(--dark-gray);
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: var(--primary-blue);
        }

        .copyright {
            width: 100%;
            margin-top: 15px;
            color: var(--dark-gray);
            font-size: 14px;
        }

        /* ===== LOADING ANIMATION ===== */
        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            color: var(--dark-blue);
        }

        .loading.active {
            display: flex;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--light-blue);
            border-top: 4px solid var(--primary-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* ===== INFO BOX ===== */
        .info-box {
            background: var(--light-blue);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-blue);
        }

        .info-box h4 {
            color: var(--dark-blue);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.1rem;
        }

        .info-box ul {
            list-style: none;
            padding-left: 0;
        }

        .info-box li {
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-dark);
        }

        .info-box li i {
            color: var(--primary-blue);
            font-size: 14px;
        }

        /* ===== FORM VALIDATION STYLES ===== */
        input:invalid,
        select:invalid,
        textarea:invalid {
            border-color: #f87171;
        }

        input:valid,
        select:valid,
        textarea:valid {
            border-color: #34d399;
        }

        /* ===== CUSTOM SELECT STYLES ===== */
        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%232563eb' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 12px;
            padding-right: 40px;
        }

        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-gray);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-blue);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--dark-blue);
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading" id="loadingOverlay">
        <div class="spinner"></div>
        <p>Processing your registration...</p>
    </div>

    <!-- Main Container -->
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-id-card"></i> National ID Registration System</h1>
            <p>Register for your National Identification Card (NIC) online. Fill out the form below to apply.</p>
        </div>
        <!-- Success Message -->
        <?php if($success_message): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> 
                <div>
                    <strong>Success!</strong><br>
                    <?php echo $success_message; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if($error_message): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> 
                <div>
                    <strong>Error:</strong><br>
                    <?php echo $error_message; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Container -->
        <div class="form-container">
            <div class="form-header">
                <h2><i class="fas fa-user-plus"></i> NIC Registration Form</h2>
                <p>Fill all required information accurately</p>
            </div>

            <form method="POST" enctype="multipart/form-data" id="registrationForm">
                <div class="form-body">
                    <div class="form-grid">
                        <!-- Personal Information -->
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Full Name <span class="required">*</span></label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required maxlength="100" placeholder="Enter your full name">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-birthday-cake"></i> Date of Birth <span class="required">*</span></label>
                            <input type="date" name="dob" value="<?php echo htmlspecialchars($dob); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-venus-mars"></i> Gender <span class="required">*</span></label>
                            <select name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $gender == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $gender == 'Female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-heart"></i> Marital Status <span class="required">*</span></label>
                            <select name="marital_status" required>
                                <option value="">Select Status</option>
                                <option value="Doob" <?php echo $marital_status == 'Doob' ? 'selected' : ''; ?>>Doob (Single)</option>
                                <option value="Xaas" <?php echo $marital_status == 'Xaas' ? 'selected' : ''; ?>>Xaas (Married)</option>
                                
                            </select>
                        </div>
                        
                        <!-- Citizenship & Contact -->
                        <div class="form-group">
                            <label><i class="fas fa-flag"></i> Citizenship <span class="required">*</span></label>
                            <select name="citizenship" required>
                                <option value="">Select Citizenship</option>
                                <option value="Muwaadin" <?php echo $citizenship == 'Muwaadin' ? 'selected' : ''; ?>>Muwaadin (Citizen)</option>
                                <option value="Soo Galooti" <?php echo $citizenship == 'Soo Galooti' ? 'selected' : ''; ?>>Soo Galooti (Immigrant)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-female"></i> Mother's Name</label>
                            <input type="text" name="mother_name" value="<?php echo htmlspecialchars($mother_name); ?>" maxlength="100" placeholder="Enter mother's full name">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-home"></i> Address</label>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($address); ?>" maxlength="200" placeholder="Enter your complete address">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" name="phone_number" value="<?php echo htmlspecialchars($phone_number); ?>" pattern="[0-9+]{10,15}" maxlength="15" placeholder="Enter phone number">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-briefcase"></i> Occupation</label>
                            <input type="text" name="occupation" value="<?php echo htmlspecialchars($occupation); ?>" maxlength="100" placeholder="Enter your occupation">
                        </div>
                        
                        <!-- Additional Info -->
                        <div class="form-group full-width">
                            <label><i class="fas fa-info-circle"></i> Additional Information</label>
                            <textarea name="additional_info" maxlength="500" placeholder="Any additional information you'd like to provide"><?php echo htmlspecialchars($additional_info); ?></textarea>
                        </div>
                        
                        <!-- Photo Upload -->
                        <div class="form-group full-width">
                            <label><i class="fas fa-camera"></i> Photo Upload</label>
                            <div class="photo-upload">
                                <div class="file-input-wrapper">
                                    <button type="button" class="file-input-btn">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <span>Choose Profile Photo (Max 5MB)</span>
                                    </button>
                                    <input type="file" name="photo" id="photoInput" accept="image/*" onchange="previewPhoto(event)">
                                </div>
                                
                                <div class="photo-preview-container">
                                    <div id="photoPreviewContainer">
                                        <div class="photo-preview" id="photoPreview">
                                            <img src="" alt="Photo Preview">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-footer">
                    <div class="form-note">
                        <i class="fas fa-shield-alt"></i>
                        <span>Your information is secure and confidential</span>
                    </div>
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-paper-plane"></i> Submit Registration
                    </button>
                </div>
            </form>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-id-card"></i>
                    <span>NIC Registration System</span>
                </div>
                <div class="footer-links">
                    <a href="#"><i class="fas fa-info-circle"></i> About</a>
                    <a href="#"><i class="fas fa-question-circle"></i> Help</a>
                    <a href="#"><i class="fas fa-phone"></i> Contact</a>
                    <a href="#"><i class="fas fa-shield-alt"></i> Privacy</a>
                </div>
                <div class="copyright">
                    <p>&copy; <?php echo date('Y'); ?> National ID Registration System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ======================
        // UTILITY FUNCTIONS
        // ======================
        function showLoading() {
            document.getElementById('loadingOverlay').classList.add('active');
            return true;
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').classList.remove('active');
        }

        // ======================
        // PHOTO PREVIEW
        // ======================
        function previewPhoto(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('photoPreview');
            const previewImg = preview.querySelector('img');
            
            if (file) {
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Only JPG, PNG and GIF images are allowed');
                    event.target.value = '';
                    return;
                }
                
                // Validate file size (5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('Image size must be less than 5MB');
                    event.target.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }

        // ======================
        // FORM VALIDATION
        // ======================
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#ef4444';
                    if (!field.reportValidity) {
                        field.focus();
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill all required fields marked with *');
                return false;
            }
            
            // Validate date of birth (must be at least 18 years old)
            const dobInput = document.querySelector('input[name="dob"]');
            if (dobInput.value) {
                const dob = new Date(dobInput.value);
                const today = new Date();
                const minAgeDate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
                
                if (dob > minAgeDate) {
                    e.preventDefault();
                    alert('You must be at least 18 years old to register');
                    dobInput.style.borderColor = '#ef4444';
                    dobInput.focus();
                    return false;
                }
            }
            
            // Show loading
            showLoading();
            return true;
        });

        // ======================
        // INPUT FORMATTING
        // ======================
        const phoneInput = document.querySelector('input[name="phone_number"]');
        if (phoneInput) {
            phoneInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9+]/g, '');
            });
        }

        // ======================
        // AUTO-HIDE MESSAGES
        // ======================
        <?php if($success_message || $error_message): ?>
            setTimeout(function() {
                const messages = document.querySelectorAll('.message');
                messages.forEach(message => {
                    message.style.opacity = '0';
                    message.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        if (message.parentNode) {
                            message.parentNode.removeChild(message);
                        }
                    }, 300);
                });
            }, 5000);
        <?php endif; ?>

        // ======================
        // PAGE LOAD ACTIONS
        // ======================
        document.addEventListener('DOMContentLoaded', function() {
            // Set minimum and maximum dates for DOB
            const dobInput = document.querySelector('input[name="dob"]');
            if (dobInput) {
                const today = new Date();
                const maxDate = new Date(today.getFullYear() - 100, today.getMonth(), today.getDate());
                const minDate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
                
                dobInput.max = today.toISOString().split('T')[0];
                dobInput.min = maxDate.toISOString().split('T')[0];
                
                // If no value set, default to 18 years ago
                if (!dobInput.value) {
                    dobInput.value = minDate.toISOString().split('T')[0];
                }
            }
            
            // Show photo preview if exists
            const photoPath = '<?php echo $photo_path ?>';
            if (photoPath) {
                const preview = document.getElementById('photoPreview');
                const previewImg = document.getElementById('photoPreview').querySelector('img');
                previewImg.src = photoPath;
                preview.style.display = 'block';
            }
            
            // Auto-focus first field if form is empty
            const firstField = document.querySelector('input[name="full_name"]');
            if (firstField && !firstField.value) {
                firstField.focus();
            }
        });

        // ======================
        // REAL-TIME VALIDATION
        // ======================
        const inputs = document.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.style.borderColor = '#ef4444';
                } else {
                    this.style.borderColor = '#e2e8f0';
                }
            });
            
            input.addEventListener('focus', function() {
                this.style.borderColor = '#2563eb';
            });
        });

        // ======================
        // FORM RESET AFTER SUCCESS
        // ======================
        <?php if($success_message): ?>
            window.addEventListener('load', function() {
                // Scroll to success message
                const message = document.querySelector('.message.success');
                if (message) {
                    message.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        <?php endif; ?>
    </script>
</body>
</html>