<?php
session_start();
include 'db.php'; // DB connection

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_username = $_SESSION['username'] ?? 'Admin';

// Auto-generate NIC number
function generateNICNumber($conn) {
    $row = $conn->query("SELECT MAX(id) AS max_id FROM nic_records")
                ->fetch_assoc();
    $nextId = $row['max_id'] ? $row['max_id'] + 1 : 1;
    return 'SOM' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
}

// Initialize blank/defaults
$id              = '';
$full_name       = '';
$dob             = '';
$gender          = '';
$marital_status  = '';
$citizenship     = '';
$mother_name     = '';
$address         = '';
$phone_number    = '';
$occupation      = '';
$additional_info = '';
$photo_path      = '';
$is_edit_mode = false;
$success_message = '';
$error_message = '';

// If editing, load existing record
if (!empty($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM nic_records WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    if ($data) {
        extract($data);
        $is_edit_mode = true;
    }
    $stmt->close();
}

// Handle form submission (insert or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gather POST data
    $full_name       = trim($_POST['full_name']);
    $dob             = $_POST['dob'];
    $gender          = $_POST['gender'];
    $marital_status  = $_POST['marital_status'];
    $citizenship     = $_POST['citizenship'];
    $mother_name     = trim($_POST['mother_name']);
    $address         = trim($_POST['address']);
    $phone_number    = trim($_POST['phone_number']);
    $occupation      = trim($_POST['occupation']);
    $additional_info = trim($_POST['additional_info']);
    
    // Keep existing photo if not uploading new one
    if (!empty($_POST['existing_photo'])) {
        $photo_path = $_POST['existing_photo'];
    }

    // Handle photo if uploaded
    if (!empty($_FILES['photo']['tmp_name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $filename   = uniqid() . "_" . basename($_FILES["photo"]["name"]);
        $target_file = $target_dir . $filename;
        
        // Check file type
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($imageFileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                $photo_path = $target_file;
                // Delete old photo if exists and updating
                if (!empty($_POST['id']) && !empty($_POST['old_photo_path']) && $_POST['old_photo_path'] != $target_file) {
                    if (file_exists($_POST['old_photo_path'])) {
                        unlink($_POST['old_photo_path']);
                    }
                }
            } else {
                $error_message = 'Error uploading photo';
            }
        } else {
            $error_message = 'Only JPG, JPEG, PNG & GIF files are allowed';
        }
    }

    if (!empty($_POST['id'])) {
        // UPDATE existing record
        $id = (int)$_POST['id'];
        $date_updated = date("Y-m-d H:i:s");

        $sql = "UPDATE nic_records SET
            full_name=?, dob=?, gender=?, marital_status=?, citizenship=?,
            mother_name=?, address=?, phone_number=?, occupation=?,
            additional_info=?, photo_path=?, date_updated=?
            WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssssssssssi",
            $full_name, $dob, $gender, $marital_status, $citizenship,
            $mother_name, $address, $phone_number, $occupation,
            $additional_info, $photo_path, $date_updated, $id
        );
        if ($stmt->execute()) {
            $success_message = 'Record updated successfully';
            // Refresh page to show updated data
            header("Location: Update.php");
            exit();
        } else {
            $error_message = 'Error updating record: ' . $conn->error;
        }
        $stmt->close();
    } else {
        // INSERT new record
        $nic_number   = generateNICNumber($conn);
        $date_created = date("Y-m-d H:i:s");

        $sql = "INSERT INTO nic_records (
            full_name, dob, gender, marital_status, citizenship, mother_name,
            address, phone_number, occupation, additional_info, nic_number,
            photo_path, date_created, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssssss",
            $full_name, $dob, $gender, $marital_status, $citizenship,
            $mother_name, $address, $phone_number, $occupation,
            $additional_info, $nic_number, $photo_path, $date_created
        );
        if ($stmt->execute()) {
            $success_message = 'Record inserted successfully. NIC Number: ' . $nic_number;
            // Reset form after successful insert
            $full_name = $dob = $gender = $marital_status = $citizenship = 
            $mother_name = $address = $phone_number = $occupation = 
            $additional_info = $photo_path = '';
            $is_edit_mode = false;
        } else {
            $error_message = 'Error inserting record: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch all NIC records for display
$records = $conn->query("SELECT * FROM nic_records ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage NIC Records - Admin Panel</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
  <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    :root {
        --primary-blue: #2563eb;
        --dark-blue: #1e40af;
        --light-blue: #dbeafe;
        --success-green: #10b981;
        --warning-orange: #f59e0b;
        --danger-red: #ef4444;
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
        display: flex;
    }

    /* ===== MAIN CONTENT ===== */
  

    /* Page Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: white;
        padding: 25px 30px;
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        margin-bottom: 30px;
    }

    .page-title h1 {
        color: var(--dark-blue);
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .page-title p {
        color: var(--gray-500);
        font-size: 15px;
    }

    .add-new-btn {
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
        font-size: 15px;
    }

    .add-new-btn:hover {
        background: #0da271;
        transform: translateY(-2px);
    }

    /* Success/Error Messages */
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

    /* ===== FORM MODAL ===== */
    .form-modal {
        display: <?= $is_edit_mode ? 'flex' : 'none' ?>;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 20px;
        animation: fadeIn 0.3s ease-out;
    }

    .form-modal.active {
        display: flex;
    }

    .modal-content {
        background: white;
        border-radius: 15px;
        width: 90%;
        max-width: 900px;
        max-height: 90vh;
        overflow-y: auto;
        animation: slideUp 0.3s ease-out;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    }

    .modal-header {
        padding: 25px 30px;
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
        border-radius: 15px 15px 0 0;
        color: white;
    }

    .modal-header h2 {
        font-size: 22px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .close-modal {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: none;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 20px;
        transition: all 0.3s ease;
    }

    .close-modal:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: rotate(90deg);
    }

    .modal-body {
        padding: 30px;
    }

    /* Form Grid */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 25px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--gray-700);
        font-size: 14px;
    }

    .form-group label.required::after {
        content: " *";
        color: var(--danger-red);
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid var(--gray-200);
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s ease;
        background: white;
    }

    .form-group textarea {
        min-height: 100px;
        resize: vertical;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--primary-blue);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    /* Photo Upload */
    .photo-upload-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 15px;
        padding: 20px;
        border: 2px dashed var(--gray-300);
        border-radius: 10px;
        background: var(--gray-50);
    }

    .photo-preview {
        position: relative;
        width: 200px;
        height: 250px;
    }

    .photo-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 8px;
        border: 2px solid var(--gray-200);
    }

    .photo-placeholder {
        width: 200px;
        height: 250px;
        background: var(--gray-100);
        border-radius: 8px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: var(--gray-500);
        border: 2px dashed var(--gray-300);
    }

    .photo-placeholder i {
        font-size: 48px;
        margin-bottom: 15px;
        color: var(--gray-400);
    }

    .photo-upload-btn {
        background: var(--primary-blue);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }

    .photo-upload-btn:hover {
        background: var(--dark-blue);
    }

    /* Form Actions */
    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid var(--gray-200);
        justify-content: flex-end;
    }

    .btn {
        padding: 12px 25px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 15px;
        min-width: 120px;
        justify-content: center;
    }

    .btn-primary {
        background: var(--primary-blue);
        color: white;
    }

    .btn-primary:hover {
        background: var(--dark-blue);
        transform: translateY(-2px);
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

    /* Table Container */
    .table-container {
        background: white;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        overflow: hidden;
    }

    .table-container h3 {
        color: var(--gray-800);
        margin-bottom: 20px;
        font-size: 20px;
    }

    .dataTables_wrapper {
        margin-top: 20px;
    }

    .dataTables_wrapper table {
        width: 100% !important;
        border-collapse: collapse;
    }

    .dataTables_wrapper th {
        background: var(--gray-50);
        padding: 15px 20px;
        text-align: left;
        font-weight: 600;
        color: var(--gray-700);
        border-bottom: 2px solid var(--gray-200);
        white-space: nowrap;
    }

    .dataTables_wrapper td {
        padding: 12px 20px;
        border-bottom: 1px solid var(--gray-100);
        vertical-align: middle;
    }

    .dataTables_wrapper tr:hover {
        background: var(--gray-50);
    }

    /* Status Badges */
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

    /* User Avatar */
    .user-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--gray-200);
    }

    .avatar-placeholder {
        width: 50px;
        height: 50px;
        background: var(--light-blue);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary-blue);
        font-weight: 600;
        font-size: 16px;
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 8px;
    }

    .action-btn {
        padding: 6px 12px;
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

    .edit-btn {
        background: var(--light-blue);
        color: var(--primary-blue);
    }

    .edit-btn:hover {
        background: var(--primary-blue);
        color: white;
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideUp {
        from { 
            opacity: 0; 
            transform: translateY(50px); 
        }
        to { 
            opacity: 1; 
            transform: translateY(0); 
        }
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

    /* Responsive */
    @media (max-width: 1024px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
        
        .main-content {
            margin-left: 0;
            padding: 20px;
            width: 100%;
        }
        
        .modal-content {
            width: 95%;
            margin: 10px;
        }
    }

    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: stretch;
            gap: 15px;
            padding: 20px;
        }
        
        .form-actions {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .table-container {
            padding: 15px;
            overflow-x: auto;
        }
        
        .photo-preview,
        .photo-placeholder {
            width: 150px;
            height: 200px;
        }
    }

    @media (max-width: 480px) {
        .main-content {
            padding: 15px;
        }
        
        .modal-body {
            padding: 20px;
        }
    }
  </style>
</head>
<body>
  
<?php require_once 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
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

        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title">
                <h1>Manage NIC Records</h1>
                <p>Add and edit citizen records in the system</p>
            </div>
            <button class="add-new-btn" id="openFormModal">
                <i class="fas fa-plus"></i>
                Add New Citizen
            </button>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <h3>All Citizen Records</h3>
            <table id="nicTable" class="display">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>NIC #</th>
                        <th>Full Name</th>
                        <th>DOB</th>
                        <th>Gender</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Photo</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $records->fetch_assoc()): 
                        $status = $row['status'] ?? 'pending';
                        $status_class = $status === 'approved' ? 'status-approved' : 
                                       ($status === 'rejected' ? 'status-rejected' : 'status-pending');
                        $status_text = ucfirst($status);
                        $initials = strtoupper(substr($row['full_name'], 0, 1));
                    ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><strong><?= $row['nic_number'] ?></strong></td>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= date('M d, Y', strtotime($row['dob'])) ?></td>
                        <td><?= $row['gender'] ?></td>
                        <td><?= $row['phone_number'] ?: 'N/A' ?></td>
                        <td><?= htmlspecialchars(substr($row['address'], 0, 30)) . (strlen($row['address']) > 30 ? '...' : '') ?></td>
                        <td>
                            <?php if($row['photo_path']): ?>
                                <img src="<?= $row['photo_path'] ?>" alt="Photo" class="user-avatar"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="avatar-placeholder" style="display:none;">
                                    <?= $initials ?>
                                </div>
                            <?php else: ?>
                                <div class="avatar-placeholder">
                                    <?= $initials ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?= $status_class ?>">
                                <?= $status_text ?>
                            </span>
                        </td>
                        <td><?= date('M d, Y', strtotime($row['date_created'])) ?></td>
                        <td><?= $row['date_updated'] ? date('M d, Y', strtotime($row['date_updated'])) : '—' ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="?id=<?= $row['id'] ?>" class="action-btn edit-btn">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Modal -->
    <div class="form-modal" id="formModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-<?= $is_edit_mode ? 'edit' : 'user-plus' ?>"></i>
                    <?= $is_edit_mode ? 'Edit Citizen Record' : 'Add New Citizen' ?>
                </h2>
                <button class="close-modal" id="closeFormModal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data" id="citizenForm">
                    <?php if($is_edit_mode): ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="existing_photo" id="existingPhoto" value="<?= $photo_path ?>">
                        <input type="hidden" name="old_photo_path" value="<?= $photo_path ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <!-- Personal Information -->
                        <div class="form-group">
                            <label class="required">Full Name</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>" required placeholder="Enter full name" id="fullName">
                        </div>
                        
                        <div class="form-group">
                            <label class="required">Date of Birth</label>
                            <input type="date" name="dob" value="<?= htmlspecialchars($dob) ?>" required id="dob">
                        </div>
                        
                        <div class="form-group">
                            <label class="required">Gender</label>
                            <select name="gender" required id="gender">
                                <option value="">Select Gender</option>
                                <option value="Male" <?= $gender=='Male'?'selected':'' ?>>Male</option>
                                <option value="Female" <?= $gender=='Female'?'selected':'' ?>>Female</option>
                                <option value="Other" <?= $gender=='Other'?'selected':'' ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="required">Marital Status</label>
                            <select name="marital_status" required id="maritalStatus">
                                <option value="">Select Status</option>
                                <option value="Single" <?= $marital_status=='Single'?'selected':'' ?>>Single</option>
                                <option value="Married" <?= $marital_status=='Married'?'selected':'' ?>>Married</option>
                                <option value="Divorced" <?= $marital_status=='Divorced'?'selected':'' ?>>Divorced</option>
                                <option value="Widowed" <?= $marital_status=='Widowed'?'selected':'' ?>>Widowed</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="required">Citizenship</label>
                            <select name="citizenship" required id="citizenship">
                                <option value="">Select Citizenship</option>
                                <option value="Citizen" <?= $citizenship=='Citizen'?'selected':'' ?>>Citizen</option>
                                <option value="Foreigner" <?= $citizenship=='Foreigner'?'selected':'' ?>>Foreigner</option>
                                <option value="Dual" <?= $citizenship=='Dual'?'selected':'' ?>>Dual Citizen</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Mother's Name</label>
                            <input type="text" name="mother_name" value="<?= htmlspecialchars($mother_name) ?>" placeholder="Mother's full name" id="motherName">
                        </div>
                        
                        <!-- Contact Information -->
                        <div class="form-group">
                            <label>Address</label>
                            <input type="text" name="address" value="<?= htmlspecialchars($address) ?>" placeholder="Full address" id="address">
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone_number" value="<?= htmlspecialchars($phone_number) ?>" placeholder="Phone number" id="phoneNumber">
                        </div>
                        
                        <div class="form-group">
                            <label>Occupation</label>
                            <input type="text" name="occupation" value="<?= htmlspecialchars($occupation) ?>" placeholder="Occupation" id="occupation">
                        </div>
                        
                        <!-- Photo Upload (Full Width) -->
                        <div class="form-group full-width">
                            <label>Citizen Photo</label>
                            <div class="photo-upload-container">
                                <!-- Current Photo or Placeholder -->
                                <div id="photoPreviewContainer">
                                    <?php if($photo_path): ?>
                                        <div class="photo-preview">
                                            <img id="photoPreview" src="<?= $photo_path ?>" alt="Current Photo">
                                        </div>
                                    <?php else: ?>
                                        <div class="photo-placeholder" id="photoPlaceholder">
                                            <i class="fas fa-user"></i>
                                            <span>No photo selected</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Upload Button -->
                                <label class="photo-upload-btn">
                                    <i class="fas fa-camera"></i>
                                    <?= $photo_path ? 'Change Photo' : 'Upload Photo' ?>
                                    <input type="file" name="photo" accept="image/*" id="photoInput" style="display: none;" onchange="previewPhoto(event)">
                                </label>
                                <small style="color: var(--gray-500);">Max size: 5MB | Formats: JPG, PNG, GIF</small>
                            </div>
                        </div>
                        
                        <!-- Additional Information -->
                        <div class="form-group full-width">
                            <label>Additional Information</label>
                            <textarea name="additional_info" placeholder="Any additional information..." id="additionalInfo"><?= htmlspecialchars($additional_info) ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <a href="Update.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-<?= $is_edit_mode ? 'save' : 'plus' ?>"></i>
                            <?= $is_edit_mode ? 'Update Record' : 'Add Citizen' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script>
        // Initialize DataTable
        $(document).ready(() => {
            $('#nicTable').DataTable({
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                order: [[0, 'desc']],
                responsive: true,
                language: {
                    search: "Search records:",
                    lengthMenu: "Show _MENU_ records per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ records",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                dom: '<"top"lf>rt<"bottom"ip><"clear">'
            });
        });

        // Modal Functions
        const formModal = document.getElementById('formModal');

        // Open form modal
        document.getElementById('openFormModal').addEventListener('click', () => {
            resetForm();
            formModal.classList.add('active');
        });

        // Close form modal
        document.getElementById('closeFormModal').addEventListener('click', () => {
            formModal.classList.remove('active');
            resetForm();
            window.location.href = 'Update.php';
        });

        // Close modal when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('form-modal')) {
                formModal.classList.remove('active');
                resetForm();
                window.location.href = 'Update.php';
            }
        });

        // Reset form
        function resetForm() {
            document.getElementById('citizenForm').reset();
            document.getElementById('fullName').value = '';
            document.getElementById('dob').value = '';
            document.getElementById('gender').value = '';
            document.getElementById('maritalStatus').value = '';
            document.getElementById('citizenship').value = '';
            document.getElementById('motherName').value = '';
            document.getElementById('address').value = '';
            document.getElementById('phoneNumber').value = '';
            document.getElementById('occupation').value = '';
            document.getElementById('additionalInfo').value = '';
            
            // Reset photo preview
            const photoPreview = document.getElementById('photoPreview');
            const photoPlaceholder = document.getElementById('photoPlaceholder');
            const photoPreviewContainer = document.getElementById('photoPreviewContainer');
            
            if (photoPreview) photoPreview.src = '';
            if (photoPlaceholder) photoPlaceholder.style.display = 'flex';
            if (photoPreviewContainer) {
                photoPreviewContainer.innerHTML = `
                    <div class="photo-placeholder" id="photoPlaceholder">
                        <i class="fas fa-user"></i>
                        <span>No photo selected</span>
                    </div>
                `;
            }
            
            // Reset hidden inputs
            document.getElementById('existingPhoto') && (document.getElementById('existingPhoto').value = '');
            
            // Update modal title
            const modalTitle = document.querySelector('.modal-header h2');
            if (modalTitle) {
                modalTitle.innerHTML = '<i class="fas fa-user-plus"></i> Add New Citizen';
            }
            
            // Update submit button
            const submitBtn = document.querySelector('.btn-primary');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-plus"></i> Add Citizen';
            }
        }

        // Photo preview function
        function previewPhoto(event) {
            const file = event.target.files[0];
            const previewContainer = document.getElementById('photoPreviewContainer');
            
            if (!file) {
                previewContainer.innerHTML = `
                    <div class="photo-placeholder" id="photoPlaceholder">
                        <i class="fas fa-user"></i>
                        <span>No photo selected</span>
                    </div>
                `;
                return;
            }

            // Check file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size exceeds 5MB limit');
                event.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                previewContainer.innerHTML = `
                    <div class="photo-preview">
                        <img id="photoPreview" src="${e.target.result}" alt="Photo Preview">
                    </div>
                `;
            };
            reader.readAsDataURL(file);
        }

        // Handle form submission
        document.getElementById('citizenForm')?.addEventListener('submit', function(e) {
            // Form validation
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = 'var(--danger-red)';
                    isValid = false;
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields marked with *');
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            // Re-enable button after 5 seconds if form doesn't submit
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        });

        // Auto-close modals on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                formModal.classList.remove('active');
                resetForm();
                window.location.href = 'Update.php';
            }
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

        // Show modal on page load if in edit mode
        <?php if($is_edit_mode): ?>
            document.addEventListener('DOMContentLoaded', () => {
                formModal.classList.add('active');
            });
        <?php endif; ?>
    </script>
</body>
</html>