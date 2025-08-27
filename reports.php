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

// Get comprehensive statistics
try {
    // Property statistics
    $total_properties = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
    $properties_for_sale = $pdo->query("
        SELECT COUNT(*) FROM properties p 
        JOIN property_status ps ON p.status_id = ps.id 
        WHERE ps.name = 'For Sale'
    ")->fetchColumn();
    $properties_for_rent = $pdo->query("
        SELECT COUNT(*) FROM properties p 
        JOIN property_status ps ON p.status_id = ps.id 
        WHERE ps.name = 'For Rent'
    ")->fetchColumn();
    $featured_properties = $pdo->query("SELECT COUNT(*) FROM properties WHERE is_featured = 1")->fetchColumn();
    
    // User statistics
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $admin_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    $agent_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'agent'")->fetchColumn();
    $buyer_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'buyer'")->fetchColumn();
    $active_users = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
    
    // Inquiry statistics
    $total_inquiries = $pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
    $new_inquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
    $contacted_inquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'contacted'")->fetchColumn();
    $responded_inquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'responded'")->fetchColumn();
    $closed_inquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'closed'")->fetchColumn();
    
    // Property type distribution
    $property_types = $pdo->query("
        SELECT pt.name as type, COUNT(*) as count 
        FROM properties p
        JOIN property_types pt ON p.property_type_id = pt.id
        GROUP BY pt.id, pt.name 
        ORDER BY count DESC
    ")->fetchAll();
    
    // Property status distribution
    $property_statuses = $pdo->query("
        SELECT ps.name as status, ps.color, COUNT(*) as count 
        FROM properties p
        JOIN property_status ps ON p.status_id = ps.id
        GROUP BY ps.id, ps.name, ps.color
        ORDER BY count DESC
    ")->fetchAll();
    
    // Monthly property additions (last 12 months)
    $monthly_properties = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
        FROM properties 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
    ")->fetchAll();
    
    // Top performing agents
    $top_agents = $pdo->query("
        SELECT u.name, u.email, COUNT(p.id) as property_count,
               AVG(p.views_count) as avg_views
        FROM users u
        LEFT JOIN properties p ON u.id = p.agent_id
        WHERE u.role = 'agent'
        GROUP BY u.id, u.name, u.email
        ORDER BY property_count DESC, avg_views DESC
        LIMIT 10
    ")->fetchAll();
    
    // Recent activity
    $recent_properties = $pdo->query("
        SELECT p.title, p.created_at, u.name as agent_name
        FROM properties p
        LEFT JOIN users u ON p.agent_id = u.id
        ORDER BY p.created_at DESC
        LIMIT 5
    ")->fetchAll();
    
    $recent_inquiries = $pdo->query("
        SELECT i.message, i.created_at, u.name as user_name, p.title as property_title
        FROM inquiries i
        LEFT JOIN users u ON i.user_id = u.id
        LEFT JOIN properties p ON i.property_id = p.id
        ORDER BY i.created_at DESC
        LIMIT 5
    ")->fetchAll();
    
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
    // Initialize variables to prevent undefined errors
    $total_properties = $properties_for_sale = $properties_for_rent = $featured_properties = 0;
    $total_users = $admin_users = $agent_users = $buyer_users = $active_users = 0;
    $total_inquiries = $new_inquiries = $contacted_inquiries = $responded_inquiries = $closed_inquiries = 0;
    $property_types = $property_statuses = $monthly_properties = $top_agents = $recent_properties = $recent_inquiries = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #2196f3;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .stat-card p {
            color: #666;
            margin: 0;
        }
        
        .chart-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .chart-section h3 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.5rem;
        }
        
        .chart-container {
            position: relative;
            height: 400px;
            margin-bottom: 1rem;
        }
        
        .chart-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .chart-half {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .chart-half h3 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.3rem;
        }
        
        .chart-half .chart-container {
            height: 300px;
        }
        
        .data-table {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .data-table h3 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.5rem;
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
        
        .export-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .export-section h3 {
            margin-bottom: 1.5rem;
            color: #333;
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
            margin: 0 0.5rem;
        }
        
        .btn-primary {
            background: #2196f3;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1976d2;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e3f2fd;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2196f3;
        }
        
        .activity-info h4 {
            margin-bottom: 0.25rem;
            color: #333;
        }
        
        .activity-info p {
            color: #666;
            margin: 0;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .chart-row {
                grid-template-columns: 1fr;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <section class="hero">
        <div class="hero-content">
            <h1>Reports & Analytics</h1>
            <p>Comprehensive insights into your real estate platform</p>
        </div>
    </section>

    <section class="container" style="padding: 3rem 0;">
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h2>Platform Overview</h2>
        </div>

        <!-- Key Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-home"></i>
                <h3><?php echo number_format($total_properties); ?></h3>
                <p>Total Properties</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3><?php echo number_format($total_users); ?></h3>
                <p>Total Users</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-envelope"></i>
                <h3><?php echo number_format($total_inquiries); ?></h3>
                <p>Total Inquiries</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-star"></i>
                <h3><?php echo number_format($featured_properties); ?></h3>
                <p>Featured Properties</p>
            </div>
        </div>

        <!-- Property Statistics -->
        <div class="chart-section">
            <h3>Property Distribution</h3>
            <div class="chart-container">
                <canvas id="propertyChart"></canvas>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="chart-row">
            <div class="chart-half">
                <h3>Property Types</h3>
                <div class="chart-container">
                    <canvas id="typeChart"></canvas>
                </div>
            </div>
            
            <div class="chart-half">
                <h3>Property Statuses</h3>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Monthly Trends -->
        <div class="chart-section">
            <h3>Monthly Property Additions (Last 12 Months)</h3>
            <div class="chart-container">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>

        <!-- User Statistics -->
        <div class="chart-section">
            <h3>User Distribution</h3>
            <div class="chart-container">
                <canvas id="userChart"></canvas>
            </div>
        </div>

        <!-- Inquiry Statistics -->
        <div class="chart-section">
            <h3>Inquiry Status Distribution</h3>
            <div class="chart-container">
                <canvas id="inquiryChart"></canvas>
            </div>
        </div>

        <!-- Top Performing Agents -->
        <div class="data-table">
            <h3>Top Performing Agents</h3>
            <?php if (!empty($top_agents)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Agent</th>
                            <th>Properties</th>
                            <th>Avg Views</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_agents as $agent): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($agent['name']); ?></strong></td>
                                <td><?php echo $agent['property_count']; ?></td>
                                <td><?php echo round($agent['avg_views'], 1); ?></td>
                                <td><?php echo htmlspecialchars($agent['email']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 2rem;">No agent data available.</p>
            <?php endif; ?>
        </div>

        <!-- Recent Activity -->
        <div class="chart-row">
            <div class="chart-half">
                <h3>Recent Properties</h3>
                <?php if (!empty($recent_properties)): ?>
                    <?php foreach ($recent_properties as $property): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-home"></i>
                            </div>
                            <div class="activity-info">
                                <h4><?php echo htmlspecialchars($property['title']); ?></h4>
                                <p>Added by <?php echo htmlspecialchars($property['agent_name']); ?> on <?php echo date('M j, Y', strtotime($property['created_at'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 2rem;">No recent properties.</p>
                <?php endif; ?>
            </div>
            
            <div class="chart-half">
                <h3>Recent Inquiries</h3>
                <?php if (!empty($recent_inquiries)): ?>
                    <?php foreach ($recent_inquiries as $inquiry): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="activity-info">
                                <h4><?php echo htmlspecialchars(substr($inquiry['message'], 0, 50)) . '...'; ?></h4>
                                <p>From <?php echo htmlspecialchars($inquiry['user_name']); ?> about <?php echo htmlspecialchars($inquiry['property_title'] ?? 'General'); ?> on <?php echo date('M j, Y', strtotime($inquiry['created_at'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 2rem;">No recent inquiries.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Export Section -->
        <div class="export-section">
            <h3>Export Reports</h3>
            <p>Download comprehensive reports in various formats</p>
            <a href="export_properties.php" class="btn btn-primary">
                <i class="fas fa-download"></i> Export Properties
            </a>
            <a href="export_users.php" class="btn btn-success">
                <i class="fas fa-download"></i> Export Users
            </a>
            <a href="export_inquiries.php" class="btn btn-warning">
                <i class="fas fa-download"></i> Export Inquiries
            </a>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
        // Property Distribution Chart
        const propertyCtx = document.getElementById('propertyChart').getContext('2d');
        new Chart(propertyCtx, {
            type: 'doughnut',
            data: {
                labels: ['For Sale', 'For Rent', 'Featured'],
                datasets: [{
                    data: [<?php echo $properties_for_sale; ?>, <?php echo $properties_for_rent; ?>, <?php echo $featured_properties; ?>],
                    backgroundColor: ['#28a745', '#2196f3', '#ffc107'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Property Types Chart
        const typeCtx = document.getElementById('typeChart').getContext('2d');
        new Chart(typeCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($type) { return "'" . addslashes($type['type']) . "'"; }, $property_types)); ?>],
                datasets: [{
                    label: 'Properties',
                    data: [<?php echo implode(',', array_map(function($type) { return $type['count']; }, $property_types)); ?>],
                    backgroundColor: '#2196f3',
                    borderColor: '#1976d2',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Property Statuses Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: [<?php echo implode(',', array_map(function($status) { return "'" . addslashes($status['status']) . "'"; }, $property_statuses)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_map(function($status) { return $status['count']; }, $property_statuses)); ?>],
                    backgroundColor: [<?php echo implode(',', array_map(function($status) { return "'" . $status['color'] . "'"; }, $property_statuses)); ?>],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Monthly Properties Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($month) { return "'" . date('M Y', strtotime($month['month'] . '-01')) . "'"; }, $monthly_properties)); ?>],
                datasets: [{
                    label: 'Properties Added',
                    data: [<?php echo implode(',', array_map(function($month) { return $month['count']; }, $monthly_properties)); ?>],
                    borderColor: '#2196f3',
                    backgroundColor: 'rgba(33, 150, 243, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // User Distribution Chart
        const userCtx = document.getElementById('userChart').getContext('2d');
        new Chart(userCtx, {
            type: 'doughnut',
            data: {
                labels: ['Admins', 'Agents', 'Buyers'],
                datasets: [{
                    data: [<?php echo $admin_users; ?>, <?php echo $agent_users; ?>, <?php echo $buyer_users; ?>],
                    backgroundColor: ['#dc3545', '#2196f3', '#28a745'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Inquiry Status Chart
        const inquiryCtx = document.getElementById('inquiryChart').getContext('2d');
        new Chart(inquiryCtx, {
            type: 'bar',
            data: {
                labels: ['New', 'Contacted', 'Responded', 'Closed'],
                datasets: [{
                    label: 'Inquiries',
                    data: [<?php echo $new_inquiries; ?>, <?php echo $contacted_inquiries; ?>, <?php echo $responded_inquiries; ?>, <?php echo $closed_inquiries; ?>],
                    backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#6c757d'],
                    borderColor: ['#e0a800', '#138496', '#218838', '#5a6268'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
