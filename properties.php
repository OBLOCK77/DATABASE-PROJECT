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

// Handle property actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'delete':
                    $property_id = $_POST['property_id'];
                    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
                    $stmt->execute([$property_id]);
                    $message = 'Property deleted successfully!';
                    break;
                    
                case 'toggle_featured':
                    $property_id = $_POST['property_id'];
                    $featured = $_POST['featured'];
                    $stmt = $pdo->prepare("UPDATE properties SET is_featured = ? WHERE id = ?");
                    $stmt->execute([$featured, $property_id]);
                    $message = 'Property featured status updated!';
                    break;
            }
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Get all properties with details
try {
    $properties = $pdo->query("
        SELECT p.*, pt.name as property_type, ps.name as status_name, ps.color as status_color,
               u.first_name, u.last_name, u.name as agent_name
        FROM properties p
        LEFT JOIN property_types pt ON p.property_type_id = pt.id
        LEFT JOIN property_status ps ON p.status_id = ps.id
        LEFT JOIN users u ON p.agent_id = u.id
        ORDER BY p.created_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
    $properties = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Properties - Admin Dashboard</title>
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
        
        .properties-table {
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
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            color: white;
        }
        
        .featured-badge {
            background: #ffc107;
            color: #333;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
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
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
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
            <h1>Manage Properties</h1>
            <p>View, edit, and manage all property listings</p>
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

        <div class="page-header">
            <h2>Property Listings</h2>
            <a href="add_property.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Property
            </a>
        </div>

        <div class="properties-table">
            <div class="table-header">
                <h3>All Properties (<?php echo count($properties); ?>)</h3>
            </div>
            
            <div class="table-container">
                <?php if (!empty($properties)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Price</th>
                                <th>Agent</th>
                                <th>Location</th>
                                <th>Featured</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($properties as $property): ?>
                                <tr>
                                    <td>
                                        <div class="property-image">
                                            <?php if ($property['id']): ?>
                                                <?php
                                                $image_stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE property_id = ? AND is_main = 1 LIMIT 1");
                                                $image_stmt->execute([$property['id']]);
                                                $main_image = $image_stmt->fetchColumn();
                                                ?>
                                                <?php if ($main_image): ?>
                                                    <img src="../<?php echo htmlspecialchars($main_image); ?>" 
                                                         alt="<?php echo htmlspecialchars($property['title']); ?>"
                                                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                                                <?php else: ?>
                                                    <i class="fas fa-home"></i>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <i class="fas fa-home"></i>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($property['title']); ?></strong>
                                        <br>
                                        <small style="color: #666;">
                                            <?php echo htmlspecialchars($property['bedrooms']); ?> beds, 
                                            <?php echo htmlspecialchars($property['bathrooms']); ?> baths
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($property['property_type']); ?></td>
                                    <td>
                                        <span class="status-badge" style="background-color: <?php echo $property['status_color']; ?>">
                                            <?php echo htmlspecialchars($property['status_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="color: #2196f3;">
                                            $<?php echo number_format($property['price']); ?>
                                        </strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($property['agent_name'] ?? 'Unknown'); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($property['city'] . ', ' . $property['state']); ?>
                                    </td>
                                    <td>
                                        <?php if ($property['is_featured']): ?>
                                            <span class="featured-badge">Featured</span>
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <a href="../property.php?id=<?php echo $property['id']; ?>" 
                                               class="btn btn-primary btn-sm" target="_blank">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_property.php?id=<?php echo $property['id']; ?>" 
                                               class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this property?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle_featured">
                                                <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                                                <input type="hidden" name="featured" value="<?php echo $property['is_featured'] ? '0' : '1'; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-<?php echo $property['is_featured'] ? 'star' : 'star-o'; ?>"></i>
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
                        <i class="fas fa-home"></i>
                        <h3>No Properties Found</h3>
                        <p>Start by adding your first property listing.</p>
                        <a href="add_property.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Property
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
</body>
</html>
