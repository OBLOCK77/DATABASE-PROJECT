<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit();
}

try {
    // Get admin user info
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'admin'");
    $stmt->execute([$_SESSION['user_id']]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        header('Location: ../login.php');
        exit();
    }
    
    // Get quick stats
    $stats = [
        'total_properties' => $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn(),
        'total_users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'total_inquiries' => $pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn(),
        'featured_properties' => $pdo->query("SELECT COUNT(*) FROM properties WHERE is_featured = 1")->fetchColumn()
    ];
    
    // Get recent properties
    $stmt = $pdo->query("
        SELECT p.*, pt.type_name, ps.status_name, ps.status_color 
        FROM properties p 
        JOIN property_types pt ON p.property_type_id = pt.id 
        JOIN property_status ps ON p.status_id = ps.id 
        ORDER BY p.created_at DESC 
        LIMIT 5
    ");
    $recent_properties = $stmt->fetchAll();
    
    // Get recent inquiries
    $stmt = $pdo->query("
        SELECT i.*, p.title as property_title, u.username, u.email 
        FROM inquiries i 
        JOIN properties p ON i.property_id = p.id 
        JOIN users u ON i.user_id = u.id 
        ORDER BY i.created_at DESC 
        LIMIT 5
    ");
    $recent_inquiries = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RealEstate</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="hero">
        <div class="hero-content">
            <h1>Admin Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($admin['name'] ?? 'Admin'); ?>!</p>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!$admin): ?>
            <div class="alert alert-danger">Unable to load admin data. Please try again.</div>
        <?php else: ?>
        
        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-home"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_properties']; ?></div>
                <div class="stat-label">Total Properties</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_inquiries']; ?></div>
                <div class="stat-label">Total Inquiries</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-number"><?php echo $stats['featured_properties']; ?></div>
                <div class="stat-label">Featured Properties</div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <div class="action-buttons">
                <a href="add_property.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Property
                </a>
                <a href="add_user.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add User
                </a>
                <a href="properties.php" class="btn btn-outline">
                    <i class="fas fa-home"></i> Manage Properties
                </a>
                <a href="users.php" class="btn btn-outline">
                    <i class="fas fa-users"></i> Manage Users
                </a>
            </div>
        </div>
        
        <!-- Recent Properties -->
        <div class="dashboard-section">
            <h2>Recent Properties</h2>
            <div class="property-grid">
                <?php foreach ($recent_properties as $property): ?>
                    <div class="property-item">
                        <div class="property-image">
                            <?php if ($property['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($property['image_url']); ?>" alt="Property Image">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-home"></i>
                                    <span>No Image</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="property-info">
                            <h3><?php echo htmlspecialchars($property['title']); ?></h3>
                            <p class="property-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($property['city'] . ', ' . $property['state']); ?>
                            </p>
                            <p class="property-price">$<?php echo number_format($property['price']); ?></p>
                            <div class="property-status status-<?php echo $property['status_color']; ?>">
                                <?php echo htmlspecialchars($property['status_name']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Recent Inquiries -->
        <div class="dashboard-section">
            <h2>Recent Inquiries</h2>
            <div class="inquiry-list">
                <?php foreach ($recent_inquiries as $inquiry): ?>
                    <div class="inquiry-item">
                        <div class="inquiry-header">
                            <div class="inquiry-user">
                                <strong><?php echo htmlspecialchars($inquiry['username']); ?></strong>
                                <span class="inquiry-email"><?php echo htmlspecialchars($inquiry['email']); ?></span>
                            </div>
                            <span class="inquiry-time">
                                <?php echo date('M j, Y', strtotime($inquiry['created_at'])); ?>
                            </span>
                        </div>
                        <div class="inquiry-property">
                            <strong>Property:</strong> <?php echo htmlspecialchars($inquiry['property_title']); ?>
                        </div>
                        <div class="inquiry-message">
                            <?php echo htmlspecialchars(substr($inquiry['message'], 0, 100)) . (strlen($inquiry['message']) > 100 ? '...' : ''); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <?php endif; // Close the admin data check ?>
    
    <?php include '../includes/footer.php'; ?>
    
    <style>
    .action-buttons {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        margin-top: 1rem;
    }
    
    .property-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-top: 1rem;
    }
    
    .inquiry-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .inquiry-item {
        background: white;
        padding: 1rem;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .inquiry-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }
    
    .inquiry-user {
        display: flex;
        flex-direction: column;
    }
    
    .inquiry-email {
        font-size: 0.9rem;
        color: #666;
    }
    
    .inquiry-time {
        font-size: 0.9rem;
        color: #666;
    }
    
    .inquiry-property {
        margin-bottom: 0.5rem;
        color: #007bff;
    }
    
    .inquiry-message {
        color: #666;
        font-style: italic;
    }
    
    .no-image {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 200px;
        background: #f8f9fa;
        color: #666;
        font-size: 3rem;
    }
    
    .no-image span {
        font-size: 1rem;
        margin-top: 0.5rem;
    }
    </style>
</body>
</html>
