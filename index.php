<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit();
}

// Get comprehensive stats
try {
    $total_properties = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_inquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
    $total_inquiries_all = $pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
    $featured_properties = $pdo->query("SELECT COUNT(*) FROM properties WHERE is_featured = 1")->fetchColumn();
    
    // Get properties for sale and rent using proper status IDs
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
    
    // Recent properties with more details
    $recent_properties = $pdo->query("
        SELECT p.*, u.first_name, u.last_name, 
               (SELECT image_path FROM property_images WHERE property_id = p.id AND is_main = 1 LIMIT 1) as main_image
        FROM properties p 
        LEFT JOIN users u ON p.agent_id = u.id 
        ORDER BY p.created_at DESC LIMIT 6
    ")->fetchAll();
    
    // Recent inquiries
    $recent_inquiries = $pdo->query("
        SELECT i.*, p.title as property_title, p.price, u.first_name, u.last_name
        FROM inquiries i 
        LEFT JOIN properties p ON i.property_id = p.id 
        LEFT JOIN users u ON i.user_id = u.id 
        ORDER BY i.created_at DESC LIMIT 5
    ")->fetchAll();
    
    // Property type distribution
    $property_types = $pdo->query("
        SELECT pt.name as type, COUNT(*) as count 
        FROM properties p
        JOIN property_types pt ON p.property_type_id = pt.id
        GROUP BY pt.id, pt.name 
        ORDER BY count DESC
    ")->fetchAll();
    
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
    // Initialize variables to prevent undefined errors
    $total_properties = 0;
    $total_users = 0;
    $total_inquiries = 0;
    $total_inquiries_all = 0;
    $featured_properties = 0;
    $properties_for_sale = 0;
    $properties_for_rent = 0;
    $recent_properties = [];
    $recent_inquiries = [];
    $property_types = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RealEstate</title>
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
            font-size: 1.1rem;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .dashboard-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .dashboard-section h3 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.5rem;
        }
        
        .property-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .property-item:last-child {
            border-bottom: none;
        }
        
        .property-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
        }
        
        .property-info h4 {
            margin-bottom: 0.25rem;
            color: #333;
        }
        
        .property-info p {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .property-price {
            font-weight: bold;
            color: #2196f3;
        }
        
        .inquiry-item {
            padding: 1rem 0;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .inquiry-item:last-child {
            border-bottom: none;
        }
        
        .inquiry-item h4 {
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .inquiry-item p {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .chart-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .chart-container h3 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.5rem;
        }
        
        .chart-bar {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .chart-label {
            width: 120px;
            font-weight: 500;
            color: #333;
        }
        
        .chart-progress {
            flex: 1;
            height: 20px;
            background: #e1e5e9;
            border-radius: 10px;
            overflow: hidden;
            margin: 0 1rem;
        }
        
        .chart-fill {
            height: 100%;
            background: linear-gradient(135deg, #2196f3 0%, #00bcd4 100%);
            border-radius: 10px;
            transition: width 0.3s ease;
        }
        
        .chart-value {
            width: 60px;
            text-align: right;
            font-weight: bold;
            color: #2196f3;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1rem;
            background: white;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .action-btn:hover {
            border-color: #2196f3;
            color: #2196f3;
            transform: translateY(-2px);
        }
        
        .action-btn i {
            font-size: 1.2rem;
        }
        
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            <h1>Admin Dashboard</h1>
            <p>Manage your real estate platform</p>
        </div>
    </section>

    <section class="container" style="padding: 3rem 0;">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="properties.php" class="action-btn">
                <i class="fas fa-home"></i>
                Manage Properties
            </a>
            <a href="users.php" class="action-btn">
                <i class="fas fa-users"></i>
                Manage Users
            </a>
            <a href="inquiries.php" class="action-btn">
                <i class="fas fa-envelope"></i>
                View Inquiries
            </a>
            <a href="reports.php" class="action-btn">
                <i class="fas fa-chart-bar"></i>
                View Reports
            </a>
        </div>

        <!-- Statistics Grid -->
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
                <i class="fas fa-star"></i>
                <h3><?php echo number_format($featured_properties); ?></h3>
                <p>Featured Properties</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-envelope"></i>
                <h3><?php echo number_format($total_inquiries); ?></h3>
                <p>New Inquiries</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-tag"></i>
                <h3><?php echo number_format($properties_for_sale); ?></h3>
                <p>Properties for Sale</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-key"></i>
                <h3><?php echo number_format($properties_for_rent); ?></h3>
                <p>Properties for Rent</p>
            </div>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <div class="dashboard-section">
                <h3>Recent Properties</h3>
                <?php if (!empty($recent_properties)): ?>
                    <?php foreach ($recent_properties as $property): ?>
                        <div class="property-item">
                            <div class="property-image">
                                <?php if ($property['main_image']): ?>
                                    <img src="../<?php echo htmlspecialchars($property['main_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($property['title']); ?>"
                                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                                <?php else: ?>
                                    <i class="fas fa-home"></i>
                                <?php endif; ?>
                            </div>
                            <div class="property-info" style="flex: 1;">
                                <h4><?php echo htmlspecialchars($property['title']); ?></h4>
                                <p>
                                    <i class="fas fa-user"></i> 
                                    <?php echo htmlspecialchars($property['first_name'] . ' ' . $property['last_name']); ?>
                                </p>
                                <p>
                                    <i class="fas fa-map-marker-alt"></i> 
                                    <?php echo htmlspecialchars($property['city'] . ', ' . $property['state']); ?>
                                </p>
                            </div>
                            <div class="property-price">
                                $<?php echo number_format($property['price']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #666; text-align: center; padding: 2rem;">No properties found.</p>
                <?php endif; ?>
            </div>
            
            <div class="dashboard-section">
                <h3>Recent Inquiries</h3>
                <?php if (!empty($recent_inquiries)): ?>
                    <?php foreach ($recent_inquiries as $inquiry): ?>
                        <div class="inquiry-item">
                            <h4><?php echo htmlspecialchars($inquiry['property_title'] ?? 'General Inquiry'); ?></h4>
                            <p>
                                <i class="fas fa-user"></i> 
                                <?php echo htmlspecialchars($inquiry['first_name'] . ' ' . $inquiry['last_name']); ?>
                            </p>
                            <p>
                                <i class="fas fa-envelope"></i> 
                                <?php echo htmlspecialchars($inquiry['email']); ?>
                            </p>
                            <p>
                                <i class="fas fa-calendar"></i> 
                                <?php echo date('M j, Y', strtotime($inquiry['created_at'])); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #666; text-align: center; padding: 2rem;">No inquiries found.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Property Type Distribution Chart -->
        <div class="chart-container">
            <h3>Property Type Distribution</h3>
            <?php if (!empty($property_types)): ?>
                <?php 
                $max_count = max(array_column($property_types, 'count'));
                foreach ($property_types as $type): 
                    $percentage = $max_count > 0 ? ($type['count'] / $max_count) * 100 : 0;
                ?>
                    <div class="chart-bar">
                        <div class="chart-label"><?php echo htmlspecialchars($type['type']); ?></div>
                        <div class="chart-progress">
                            <div class="chart-fill" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        <div class="chart-value"><?php echo $type['count']; ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #666; text-align: center; padding: 2rem;">No property type data available.</p>
            <?php endif; ?>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
</body>
</html>

