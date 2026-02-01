<?php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Set timezone
date_default_timezone_set('Africa/Nairobi');

// Delete Record
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $delete_time = date("Y-m-d H:i:s");

    // Delete photo
    $photo = $conn->query("SELECT photo_path FROM nic_records WHERE id = $delete_id")->fetch_assoc();
    if ($photo && !empty($photo['photo_path']) && file_exists($photo['photo_path'])) {
        unlink($photo['photo_path']);
    }

    // Delete from database
    $conn->query("DELETE FROM nic_records WHERE id = $delete_id");

    echo "<script>
        alert('Record ID $delete_id successfully deleted at: $delete_time');
        window.location='delete.php';
    </script>";
    exit;
}

// Get all records
$records = $conn->query("SELECT * FROM nic_records ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Delete NIC Records - Admin Panel</title>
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
        --danger-dark: #dc2626;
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
    .main-content {
        margin-left: 0px;
      
    }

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
        color: var(--danger-red);
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .page-title p {
        color: var(--gray-500);
        font-size: 15px;
    }

    .back-btn {
        background: var(--gray-200);
        color: var(--gray-700);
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
        text-decoration: none;
    }

    .back-btn:hover {
        background: var(--gray-300);
        transform: translateY(-2px);
    }

    /* Warning Banner */
    .warning-banner {
        background: linear-gradient(135deg, #fee2e2, #fecaca);
        border-left: 4px solid var(--danger-red);
        padding: 20px 25px;
        border-radius: 10px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: slideDown 0.3s ease-out;
    }

    .warning-banner i {
        color: var(--danger-red);
        font-size: 24px;
    }

    .warning-banner p {
        color: #991b1b;
        font-size: 15px;
        line-height: 1.5;
    }

    /* Table Container */
    .table-container {
        background: white;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        margin-top: 20px;
    }

    .table-container h3 {
        color: var(--gray-800);
        margin-bottom: 20px;
        font-size: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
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

    /* Photo Thumbnail */
    .photo-thumbnail {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        object-fit: cover;
        border: 2px solid var(--gray-200);
        transition: all 0.3s ease;
    }

    .photo-thumbnail:hover {
        transform: scale(1.1);
        border-color: var(--primary-blue);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .photo-placeholder {
        width: 50px;
        height: 50px;
        background: var(--gray-100);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gray-500);
        border: 2px dashed var(--gray-300);
        font-size: 12px;
        text-align: center;
        padding: 5px;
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

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 8px;
    }

    .action-btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
    }

    .edit-btn {
        background: var(--light-blue);
        color: var(--primary-blue);
    }

    .edit-btn:hover {
        background: var(--primary-blue);
        color: white;
        transform: translateY(-2px);
    }

    .delete-btn {
        background: rgba(239, 68, 68, 0.1);
        color: var(--danger-red);
    }

    .delete-btn:hover {
        background: var(--danger-red);
        color: white;
        transform: translateY(-2px);
    }

    /* Confirmation Modal */
    .confirm-modal {
        display: none;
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

    .confirm-modal.active {
        display: flex;
    }

    .modal-content {
        background: white;
        border-radius: 15px;
        width: 90%;
        max-width: 500px;
        animation: slideUp 0.3s ease-out;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    }

    .modal-header {
        padding: 25px 30px;
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(135deg, var(--danger-red), var(--danger-dark));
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
        text-align: center;
    }

    .modal-icon {
        font-size: 64px;
        color: var(--danger-red);
        margin-bottom: 20px;
    }

    .modal-body h3 {
        color: var(--gray-800);
        margin-bottom: 15px;
        font-size: 20px;
    }

    .modal-body p {
        color: var(--gray-600);
        line-height: 1.6;
        margin-bottom: 25px;
    }

    .record-details {
        background: var(--gray-50);
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
        text-align: left;
    }

    .record-details p {
        margin: 8px 0;
        color: var(--gray-700);
    }

    .record-details strong {
        color: var(--gray-900);
        min-width: 100px;
        display: inline-block;
    }

    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        justify-content: center;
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
        text-decoration: none;
    }

    .btn-secondary {
        background: var(--gray-200);
        color: var(--gray-700);
    }

    .btn-secondary:hover {
        background: var(--gray-300);
        transform: translateY(-2px);
    }

    .btn-danger {
        background: var(--danger-red);
        color: white;
    }

    .btn-danger:hover {
        background: var(--danger-dark);
        transform: translateY(-2px);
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
        
        .dataTables_wrapper th,
        .dataTables_wrapper td {
            padding: 10px 15px;
            font-size: 14px;
        }
    }

    @media (max-width: 480px) {
        .main-content {
            padding: 15px;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .warning-banner {
            padding: 15px 20px;
            flex-direction: column;
            text-align: center;
            gap: 10px;
        }
        
        .page-title h1 {
            font-size: 24px;
        }
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 50px 20px;
        color: var(--gray-500);
    }

    .empty-state i {
        font-size: 64px;
        margin-bottom: 20px;
        color: var(--gray-300);
    }

    .empty-state h3 {
        color: var(--gray-600);
        margin-bottom: 10px;
        font-size: 20px;
    }

    .empty-state p {
        color: var(--gray-500);
        max-width: 400px;
        margin: 0 auto 30px;
        line-height: 1.6;
    }
  </style>
</head>
<body>
  
<?php require_once 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title">
                <h1><i class="fas fa-trash-alt"></i> Delete NIC Records</h1>
                <p>Permanently remove citizen records from the system</p>
            </div>
           
        </div>

     
        <!-- Table Container -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> All Citizen Records</h3>
            
            <?php if($records->num_rows > 0): ?>
                <table id="nicTable" class="display">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NIC #</th>
                            <th>Full Name</th>
                            <th>Gender</th>
                            <th>DOB</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Photo</th>
                            <th>Status</th>
                            <th>Created</th>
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
                            <td><?= $row['gender'] ?></td>
                            <td><?= date('M d, Y', strtotime($row['dob'])) ?></td>
                            <td><?= $row['phone_number'] ?: 'N/A' ?></td>
                            <td><?= htmlspecialchars(substr($row['address'], 0, 30)) . (strlen($row['address']) > 30 ? '...' : '') ?></td>
                            <td>
                                <?php if($row['photo_path'] && file_exists($row['photo_path'])): ?>
                                    <img src="<?= $row['photo_path'] ?>" alt="Photo" class="photo-thumbnail"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="photo-placeholder" style="display:none;">
                                        <?= $initials ?>
                                    </div>
                                <?php else: ?>
                                    <div class="photo-placeholder">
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
                            <td>
                                <div class="action-buttons">
                                    
                                    <button onclick="showDeleteModal(<?= $row['id'] ?>, '<?= addslashes($row['full_name']) ?>', '<?= $row['nic_number'] ?>', '<?= $row['photo_path'] ?>')" 
                                            class="action-btn delete-btn">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-database"></i>
                    <h3>No Records Found</h3>
                    <p>There are no citizen records in the system. Add new records from the main page.</p>
                    <a href="Update.php" class="btn btn-secondary">
                        <i class="fas fa-plus"></i> Add New Records
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="confirm-modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-exclamation-triangle"></i>
                    Confirm Deletion
                </h2>
                <button class="close-modal" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="modal-icon">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h3>Delete This Record?</h3>
                <p>This action cannot be undone. Are you sure you want to permanently delete this citizen record?</p>
                
                <div class="record-details" id="recordDetails">
                    <!-- Details will be populated by JavaScript -->
                </div>
                
                <div class="form-actions">
                    <button class="btn btn-secondary" onclick="closeDeleteModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Delete Permanently
                    </a>
                </div>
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
                    infoEmpty: "No records available",
                    zeroRecords: "No matching records found",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                dom: '<"top"lf>rt<"bottom"ip><"clear">',
                columnDefs: [
                    { responsivePriority: 1, targets: 0 }, // ID
                    { responsivePriority: 2, targets: 2 }, // Name
                    { responsivePriority: 3, targets: 10 } // Actions
                ]
            });
        });

        // Delete Modal Functions
        const deleteModal = document.getElementById('deleteModal');
        let recordToDelete = null;

        function showDeleteModal(id, name, nic, photo) {
            recordToDelete = id;
            
            // Populate record details
            document.getElementById('recordDetails').innerHTML = `
                <p><strong>Record ID:</strong> ${id}</p>
                <p><strong>Name:</strong> ${name}</p>
                <p><strong>NIC Number:</strong> ${nic}</p>
                <p><strong>Has Photo:</strong> ${photo ? 'Yes' : 'No'}</p>
            `;
            
            // Set delete link
            document.getElementById('confirmDeleteBtn').href = `delete.php?delete=${id}`;
            
            // Show modal
            deleteModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteModal() {
            deleteModal.classList.remove('active');
            recordToDelete = null;
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('confirm-modal')) {
                if (confirm('Are you sure you want to cancel deletion?')) {
                    closeDeleteModal();
                }
            }
        });

        // Auto-close modals on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && deleteModal.classList.contains('active')) {
                closeDeleteModal();
            }
        });

        // Prevent accidental navigation
        window.addEventListener('beforeunload', function(e) {
            if (deleteModal.classList.contains('active')) {
                e.preventDefault();
                e.returnValue = 'You have a pending deletion. Are you sure you want to leave?';
            }
        });

        // Add confirmation for delete action
        document.getElementById('confirmDeleteBtn').addEventListener('click', function(e) {
            if (!confirm('Final confirmation: Delete this record permanently?')) {
                e.preventDefault();
            }
        });

        // Handle photo preview on error
        document.querySelectorAll('.photo-thumbnail').forEach(img => {
            img.onerror = function() {
                this.style.display = 'none';
                const placeholder = this.nextElementSibling;
                if (placeholder) {
                    placeholder.style.display = 'flex';
                }
            };
        });
    </script>
</body>
</html>