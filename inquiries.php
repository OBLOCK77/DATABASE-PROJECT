<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

// Handle inquiry actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'delete':
                    $inquiry_id = $_POST['inquiry_id'];
                    $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
                    $stmt->execute([$inquiry_id]);
                    $message = 'Inquiry deleted successfully!';
                    break;
                    
                case 'update_status':
                    $inquiry_id = $_POST['inquiry_id'];
                    $new_status = $_POST['new_status'];
                    $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
                    $stmt->execute([$new_status, $inquiry_id]);
                    $message = 'Inquiry status updated!';
                    break;
            }
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Get all inquiries with details
try {
    $inquiries = $pdo->query("
        SELECT i.*, p.title as property_title, p.price as property_price,
               u.name as user_name, u.email as user_email,
               a.name as agent_name, a.email as agent_email
        FROM inquiries i
        LEFT JOIN properties p ON i.property_id = p.id
        LEFT JOIN users u ON i.user_id = u.id
        LEFT JOIN users a ON i.agent_id = a.id
        ORDER BY i.created_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
    $inquiries = [];
}

// Get status counts for stats
$status_counts = [];
if (!empty($inquiries)) {
    foreach ($inquiries as $inquiry) {
        $status = $inquiry['status'] ?? 'new';
        $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Inquiries - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero {
            background: linear-gradient(135deg, #2196f3 0%, #00bcd4 100%);
            color: white;
            text-align: center;
            padding: 4rem 0;
        }
        
        .hero-content h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .hero-content p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 2rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #2196f3;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1976d2;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
        
        .inquiries-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table-header {
            background: #f8f9fa;
            padding: 1.5rem;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .table-header h3 {
            margin: 0;
            color: #333;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            color: white;
        }
        
        .status-new { background: #ffc107; color: #333; }
        .status-contacted { background: #17a2b8; color: white; }
        .status-responded { background: #28a745; color: white; }
        .status-closed { background: #6c757d; color: white; }
        
        .inquiry-message {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #2196f3;
        }
        
        .stat-card h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .stat-card p {
            color: #666;
            margin: 0;
        }
        
        .filters {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .filter-row {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-group label {
            font-weight: 500;
            color: #333;
        }
        
        .filter-group select, .filter-group input {
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            min-width: 150px;
        }
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .filter-row {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <section class="hero">
        <div class="hero-content">
            <h1>Manage Inquiries</h1>
            <p>View and manage all property inquiries</p>
        </div>
    </section>

    <section class="container" style="padding: 3rem 0;">
        <?php if ($message): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Stats Summary -->
        <div class="stats-summary">
            <div class="stat-card">
                <i class="fas fa-envelope"></i>
                <h3><?php echo count($inquiries); ?></h3>
                <p>Total Inquiries</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock"></i>
                <h3><?php echo $status_counts['new'] ?? 0; ?></h3>
                <p>New Inquiries</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-phone"></i>
                <h3><?php echo $status_counts['contacted'] ?? 0; ?></h3>
                <p>Contacted</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <h3><?php echo $status_counts['responded'] ?? 0; ?></h3>
                <p>Responded</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <h3 style="margin-bottom: 1rem; color: #333;">Filters</h3>
            <div class="filter-row">
                <div class="filter-group">
                    <label for="status_filter">Status</label>
                    <select id="status_filter" onchange="filterTable()">
                        <option value="">All Statuses</option>
                        <option value="new">New</option>
                        <option value="contacted">Contacted</option>
                        <option value="responded">Responded</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="property_filter">Property</label>
                    <input type="text" id="property_filter" placeholder="Search properties..." onkeyup="filterTable()">
                </div>
                <div class="filter-group">
                    <label for="user_filter">User</label>
                    <input type="text" id="user_filter" placeholder="Search users..." onkeyup="filterTable()">
                </div>
            </div>
        </div>

        <div class="page-header">
            <h2>Property Inquiries</h2>
            <div>
                <span style="color: #666; margin-right: 1rem;">
                    Showing <?php echo count($inquiries); ?> inquiries
                </span>
            </div>
        </div>

        <div class="inquiries-table">
            <div class="table-header">
                <h3>All Inquiries</h3>
            </div>
            
            <div class="table-container">
                <?php if (!empty($inquiries)): ?>
                    <table id="inquiriesTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>User</th>
                                <th>Property</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Agent</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inquiries as $inquiry): ?>
                                <tr data-status="<?php echo $inquiry['status'] ?? 'new'; ?>" 
                                    data-property="<?php echo strtolower($inquiry['property_title'] ?? ''); ?>"
                                    data-user="<?php echo strtolower($inquiry['user_name'] ?? ''); ?>">
                                    <td>
                                        <strong><?php echo date('M j', strtotime($inquiry['created_at'])); ?></strong>
                                        <br>
                                        <small style="color: #666;">
                                            <?php echo date('g:i A', strtotime($inquiry['created_at'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($inquiry['user_name'] ?? 'Anonymous'); ?></strong>
                                        <br>
                                        <small style="color: #666;">
                                            <?php echo htmlspecialchars($inquiry['user_email']); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($inquiry['property_title']): ?>
                                            <strong><?php echo htmlspecialchars($inquiry['property_title']); ?></strong>
                                            <br>
                                            <small style="color: #2196f3;">
                                                $<?php echo number_format($inquiry['property_price']); ?>
                                            </small>
                                        <?php else: ?>
                                            <span style="color: #999;">General Inquiry</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="inquiry-message" title="<?php echo htmlspecialchars($inquiry['message']); ?>">
                                            <?php echo htmlspecialchars(substr($inquiry['message'], 0, 100)); ?>
                                            <?php if (strlen($inquiry['message']) > 100): ?>...<?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $inquiry['status'] ?? 'new'; ?>">
                                            <?php echo ucfirst($inquiry['status'] ?? 'new'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($inquiry['agent_name']): ?>
                                            <strong><?php echo htmlspecialchars($inquiry['agent_name']); ?></strong>
                                            <br>
                                            <small style="color: #666;">
                                                <?php echo htmlspecialchars($inquiry['agent_email']); ?>
                                            </small>
                                        <?php else: ?>
                                            <span style="color: #999;">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <button type="button" class="btn btn-primary btn-sm" 
                                                    onclick="viewInquiry(<?php echo $inquiry['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="inquiry_id" value="<?php echo $inquiry['id']; ?>">
                                                <select name="new_status" onchange="this.form.submit()" style="padding: 0.25rem; border-radius: 4px; border: 1px solid #ddd;">
                                                    <option value="new" <?php echo ($inquiry['status'] ?? 'new') === 'new' ? 'selected' : ''; ?>>New</option>
                                                    <option value="contacted" <?php echo ($inquiry['status'] ?? '') === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                                                    <option value="responded" <?php echo ($inquiry['status'] ?? '') === 'responded' ? 'selected' : ''; ?>>Responded</option>
                                                    <option value="closed" <?php echo ($inquiry['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                                </select>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this inquiry?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="inquiry_id" value="<?php echo $inquiry['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-envelope"></i>
                        <h3>No Inquiries Found</h3>
                        <p>When users submit inquiries, they will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Inquiry Modal -->
    <div id="inquiryModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 12px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 id="modalTitle">Inquiry Details</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #666;">&times;</button>
            </div>
            <div id="modalContent">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
        function filterTable() {
            const statusFilter = document.getElementById('status_filter').value.toLowerCase();
            const propertyFilter = document.getElementById('property_filter').value.toLowerCase();
            const userFilter = document.getElementById('user_filter').value.toLowerCase();
            
            const rows = document.querySelectorAll('#inquiriesTable tbody tr');
            
            rows.forEach(row => {
                const status = row.getAttribute('data-status').toLowerCase();
                const property = row.getAttribute('data-property');
                const user = row.getAttribute('data-user');
                
                const statusMatch = !statusFilter || status === statusFilter;
                const propertyMatch = !propertyFilter || property.includes(propertyFilter);
                const userMatch = !userFilter || user.includes(userFilter);
                
                if (statusMatch && propertyMatch && userMatch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        function viewInquiry(inquiryId) {
            // This would typically fetch inquiry details via AJAX
            // For now, we'll show a simple message
            document.getElementById('modalTitle').textContent = 'Inquiry #' + inquiryId;
            document.getElementById('modalContent').innerHTML = `
                <p>Inquiry details would be loaded here via AJAX.</p>
                <p>Inquiry ID: ${inquiryId}</p>
                <p>This modal can be enhanced to show full inquiry details, contact information, and allow admins to respond directly.</p>
            `;
            document.getElementById('inquiryModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('inquiryModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.getElementById('inquiryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>
