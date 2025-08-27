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
    
    // Get all favorites with property and user details
    $stmt = $pdo->query("
        SELECT f.*, p.title, p.price, p.bedrooms, p.bathrooms, p.square_feet, p.city, p.state,
               pt.type_name, ps.status_name, ps.status_color,
               u.username, u.email, u.name as user_name
        FROM favorites f
        JOIN properties p ON f.property_id = p.id
        JOIN property_types pt ON p.property_type_id = pt.id
        JOIN property_status ps ON p.status_id = ps.id
        JOIN users u ON f.user_id = u.id
        ORDER BY f.created_at DESC
    ");
    $favorites = $stmt->fetchAll();
    
    // Get favorites statistics
    $stats = [
        'total_favorites' => count($favorites),
        'unique_users' => $pdo->query("SELECT COUNT(DISTINCT user_id) FROM favorites")->fetchColumn(),
        'unique_properties' => $pdo->query("SELECT COUNT(DISTINCT property_id) FROM favorites")->fetchColumn()
    ];
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Favorites - RealEstate</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="hero">
        <div class="hero-content">
            <h1>Admin Favorites</h1>
            <p>Monitor all user favorites across the platform</p>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!$admin): ?>
            <div class="alert alert-danger">Unable to load admin data. Please try again.</div>
        <?php else: ?>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_favorites']; ?></div>
                <div class="stat-label">Total Favorites</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo $stats['unique_users']; ?></div>
                <div class="stat-label">Users with Favorites</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-home"></i>
                </div>
                <div class="stat-number"><?php echo $stats['unique_properties']; ?></div>
                <div class="stat-label">Properties Favorited</div>
            </div>
        </div>
        
        <!-- Favorites List -->
        <div class="dashboard-section">
            <h2>All User Favorites</h2>
            
            <?php if (empty($favorites)): ?>
                <div class="alert alert-info">No favorites found.</div>
            <?php else: ?>
                <div class="favorites-grid">
                    <?php foreach ($favorites as $favorite): ?>
                        <div class="favorite-item">
                            <div class="favorite-header">
                                <div class="user-info">
                                    <strong><?php echo htmlspecialchars($favorite['user_name']); ?></strong>
                                    <span class="username">@<?php echo htmlspecialchars($favorite['username']); ?></span>
                                    <span class="user-email"><?php echo htmlspecialchars($favorite['email']); ?></span>
                                </div>
                                <div class="favorite-date">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('M j, Y', strtotime($favorite['created_at'])); ?>
                                </div>
                            </div>
                            
                            <div class="property-info">
                                <h3><?php echo htmlspecialchars($favorite['title']); ?></h3>
                                <div class="property-details">
                                    <span class="property-type">
                                        <i class="fas fa-home"></i>
                                        <?php echo htmlspecialchars($favorite['type_name']); ?>
                                    </span>
                                    <span class="property-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($favorite['city'] . ', ' . $favorite['state']); ?>
                                    </span>
                                    <span class="property-price">
                                        <i class="fas fa-dollar-sign"></i>
                                        $<?php echo number_format($favorite['price']); ?>
                                    </span>
                                </div>
                                <div class="property-specs">
                                    <span><i class="fas fa-bed"></i> <?php echo $favorite['bedrooms']; ?> Beds</span>
                                    <span><i class="fas fa-bath"></i> <?php echo $favorite['bathrooms']; ?> Baths</span>
                                    <span><i class="fas fa-ruler-combined"></i> <?php echo number_format($favorite['square_feet']); ?> sqft</span>
                                </div>
                                <div class="property-status status-<?php echo $favorite['status_color']; ?>">
                                    <?php echo htmlspecialchars($favorite['status_name']); ?>
                                </div>
                            </div>
                            
                            <div class="favorite-actions">
                                <a href="../properties.php?id=<?php echo $favorite['property_id']; ?>" class="btn btn-outline" target="_blank">
                                    <i class="fas fa-external-link-alt"></i> View Property
                                </a>
                                <a href="users.php?id=<?php echo $favorite['user_id']; ?>" class="btn btn-outline">
                                    <i class="fas fa-user"></i> View User
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; // Close the admin data check ?>
    
    <?php include '../includes/footer.php'; ?>
    
    <style>
    .favorites-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
        gap: 1.5rem;
        margin-top: 1rem;
    }
    
    .favorite-item {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    
    .favorite-header {
        background: #f8f9fa;
        padding: 1rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .user-info {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .username {
        color: #007bff;
        font-size: 0.9rem;
    }
    
    .user-email {
        color: #666;
        font-size: 0.9rem;
    }
    
    .favorite-date {
        color: #666;
        font-size: 0.9rem;
        text-align: right;
    }
    
    .property-info {
        padding: 1rem;
    }
    
    .property-info h3 {
        margin-bottom: 0.5rem;
        color: #333;
    }
    
    .property-details {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    
    .property-details span {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #666;
    }
    
    .property-specs {
        display: flex;
        gap: 1rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }
    
    .property-specs span {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        color: #666;
        font-size: 0.9rem;
    }
    
    .property-status {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
        text-transform: uppercase;
    }
    
    .favorite-actions {
        padding: 1rem;
        background: #f8f9fa;
        border-top: 1px solid #e9ecef;
        display: flex;
        gap: 0.5rem;
    }
    
    .favorite-actions .btn {
        flex: 1;
        text-align: center;
        padding: 0.5rem;
        font-size: 0.9rem;
    }
    
    @media (max-width: 768px) {
        .favorites-grid {
            grid-template-columns: 1fr;
        }
        
        .favorite-item {
            margin-bottom: 1rem;
        }
        
        .property-specs {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .favorite-actions {
            flex-direction: column;
        }
    }
    </style>
</body>
</html>
