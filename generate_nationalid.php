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

// Get all records
$records = $conn->query("SELECT * FROM nic_records ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Generate NIC Cards - Admin Panel</title>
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
        color: var(--primary-blue);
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

    /* Info Banner */
    .info-banner {
        background: linear-gradient(135deg, #dbeafe, #bfdbfe);
        border-left: 4px solid var(--primary-blue);
        padding: 20px 25px;
        border-radius: 10px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: slideDown 0.3s ease-out;
    }

    .info-banner i {
        color: var(--primary-blue);
        font-size: 24px;
    }

    .info-banner p {
        color: var(--gray-700);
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
        flex-wrap: wrap;
    }

    .btn-generate {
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
        min-width: 80px;
        justify-content: center;
    }

    .btn-front {
        background: rgba(37, 99, 235, 0.1);
        color: var(--primary-blue);
    }

    .btn-front:hover {
        background: var(--primary-blue);
        color: white;
        transform: translateY(-2px);
    }

    .btn-back {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success-green);
    }

    .btn-back:hover {
        background: var(--success-green);
        color: white;
        transform: translateY(-2px);
    }

    .btn-both {
        background: linear-gradient(135deg, rgba(37, 99, 235, 0.1), rgba(16, 185, 129, 0.1));
        color: var(--gray-700);
        border: 2px solid var(--gray-200);
    }

    .btn-both:hover {
        background: linear-gradient(135deg, var(--primary-blue), var(--success-green));
        color: white;
        transform: translateY(-2px);
    }

    /* Bulk Actions */
    .bulk-actions {
        background: var(--gray-50);
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        display: flex;
        gap: 15px;
        align-items: center;
        flex-wrap: wrap;
    }

    .bulk-select {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 15px;
        background: white;
        border-radius: 8px;
        border: 1px solid var(--gray-200);
    }

    .bulk-buttons {
        display: flex;
        gap: 10px;
    }

    .bulk-btn {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1px solid var(--gray-200);
        color: var(--gray-700);
        transition: all 0.3s ease;
    }

    .bulk-btn:hover {
        background: var(--primary-blue);
        color: white;
        border-color: var(--primary-blue);
    }

   

    .modal-content {
        background: white;
        border-radius: 15px;
        width: 90%;
        max-width: 800px;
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
        text-align: center;
    }

    .card-preview {
        display: flex;
        gap: 30px;
        justify-content: center;
        margin: 30px 0;
        flex-wrap: wrap;
    }

    .card {
        width: 350px;
        height: 220px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        position: relative;
        overflow: hidden;
        background: white;
    }

    .front-card {
        border: 2px solid var(--primary-blue);
    }

    .back-card {
        border: 2px solid var(--success-green);
    }

    .card-header {
        padding: 15px;
        background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
        color: white;
        font-weight: bold;
        text-align: center;
    }

    .card-body {
        padding: 20px;
    }

    .card-photo {
        width: 80px;
        height: 100px;
        object-fit: cover;
        border: 2px solid var(--gray-300);
        border-radius: 5px;
        margin-bottom: 10px;
    }

    .card-details {
        text-align: left;
        margin-top: 10px;
    }

    .card-details p {
        margin: 5px 0;
        font-size: 14px;
    }

    .card-details strong {
        color: var(--gray-700);
        min-width: 100px;
        display: inline-block;
    }

    .download-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 30px;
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

    .btn-primary {
        background: var(--primary-blue);
        color: white;
    }

    .btn-primary:hover {
        background: var(--dark-blue);
        transform: translateY(-2px);
    }

    .btn-success {
        background: var(--success-green);
        color: white;
    }

    .btn-success:hover {
        background: #0da271;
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
        
        .card {
            width: 300px;
        }
    }

    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: stretch;
            gap: 15px;
            padding: 20px;
        }
        
        .download-buttons {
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
        
        .bulk-actions {
            flex-direction: column;
            align-items: stretch;
        }
        
        .card-preview {
            flex-direction: column;
            align-items: center;
        }
    }

    @media (max-width: 480px) {
        .main-content {
            padding: 15px;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .info-banner {
            padding: 15px 20px;
            flex-direction: column;
            text-align: center;
            gap: 10px;
        }
        
        .page-title h1 {
            font-size: 24px;
        }
        
        .card {
            width: 280px;
            height: 200px;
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
                <h1><i class="fas fa-id-card"></i> Generate NIC Cards</h1>
                <p>Generate front and back ID cards for citizens</p>
            </div>
           
        </div>      
        <!-- Table Container -->
        <div class="table-container">
            <h3><i class="fas fa-list"></i> All Citizen Records</h3>
            
            <?php if($records->num_rows > 0): ?>
                <table id="nicTable" class="display">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAllHeader"></th>
                            <th>ID</th>
                            <th>NIC #</th>
                            <th>Full Name</th>
                            <th>Gender</th>
                            <th>DOB</th>
                            <th>Phone</th>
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
                            <td><input type="checkbox" class="record-checkbox" data-id="<?= $row['id'] ?>"></td>
                            <td><?= $row['id'] ?></td>
                            <td><strong><?= $row['nic_number'] ?></strong></td>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= $row['gender'] ?></td>
                            <td><?= date('M d, Y', strtotime($row['dob'])) ?></td>
                            <td><?= $row['phone_number'] ?: 'N/A' ?></td>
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
                                    <a href="front.php?id=<?= $row['id'] ?>" target="_blank" class="btn-generate btn-front">
                                        <i class="fas fa-id-card"></i> Front
                                    </a>
                                    <a href="backup.php?id=<?= $row['id'] ?>" target="_blank" class="btn-generate btn-back">
                                        <i class="fas fa-id-card-alt"></i> Back
                                    </a>
                                   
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
                    <a href="Update.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Records
                    </a>
                </div>
            <?php endif; ?>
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
                order: [[1, 'desc']],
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
                    { orderable: false, targets: [0, 10] },
                    { responsivePriority: 1, targets: 3 }, // Name
                    { responsivePriority: 2, targets: 10 } // Actions
                ]
            });
        });

        // Select/Deselect All
        document.getElementById('selectAllHeader').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.record-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            document.getElementById('selectAll').checked = this.checked;
        });

        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.record-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            document.getElementById('selectAllHeader').checked = this.checked;
        });

        // Get selected record IDs
        function getSelectedIds() {
            const checkboxes = document.querySelectorAll('.record-checkbox:checked');
            const ids = Array.from(checkboxes).map(checkbox => checkbox.dataset.id);
            return ids;
        }

        // Generate for selected records
        function generateSelected(type) {
            const ids = getSelectedIds();
            if (ids.length === 0) {
                alert('Please select at least one record');
                return;
            }

            if (ids.length === 1) {
                // Single record - redirect directly
                if (type === 'front') {
                    window.open(`front.php?id=${ids[0]}`, '_blank');
                } else {
                    window.open(`backup.php?id=${ids[0]}`, '_blank');
                }
            } else {
                // Multiple records - ask for confirmation
                if (confirm(`Generate ${type} ID cards for ${ids.length} selected records?`)) {
                    ids.forEach(id => {
                        if (type === 'front') {
                            window.open(`front.php?id=${id}`, '_blank');
                        } else {
                            window.open(`backup.php?id=${id}`, '_blank');
                        }
                    });
                }
            }
        }

        // Preview single card
        function previewCard(id) {
            // Show loading
            document.getElementById('previewContent').innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 40px; color: var(--primary-blue);"></i>
                    <p style="margin-top: 20px; color: var(--gray-600);">Loading preview...</p>
                </div>
            `;
            
            // Load preview via AJAX
            fetch(`preview_card.php?id=${id}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('previewContent').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('previewContent').innerHTML = `
                        <div style="text-align: center; padding: 40px; color: var(--danger-red);">
                            <i class="fas fa-exclamation-circle" style="font-size: 40px;"></i>
                            <p style="margin-top: 20px;">Error loading preview. Please try again.</p>
                        </div>
                    `;
                });
            
            // Show modal
            document.getElementById('previewModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        // Preview selected cards
        function previewSelected() {
            const ids = getSelectedIds();
            if (ids.length === 0) {
                alert('Please select at least one record');
                return;
            }

            if (ids.length === 1) {
                previewCard(ids[0]);
            } else {
                alert(`Preview for multiple cards will be available soon. For now, please preview one at a time.`);
            }
        }

        // Close preview modal
        function closePreviewModal() {
            document.getElementById('previewModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('preview-modal')) {
                closePreviewModal();
            }
        });

        // Auto-close modals on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && document.getElementById('previewModal').classList.contains('active')) {
                closePreviewModal();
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

        // Checkbox synchronization
        document.querySelectorAll('.record-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allChecked = document.querySelectorAll('.record-checkbox:checked').length;
                const allCheckboxes = document.querySelectorAll('.record-checkbox').length;
                
                document.getElementById('selectAll').checked = allChecked === allCheckboxes;
                document.getElementById('selectAllHeader').checked = allChecked === allCheckboxes;
            });
        });
    </script>
</body>
</html>