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

// Get property types and statuses for form
try {
    $property_types = $pdo->query("SELECT * FROM property_types WHERE is_active = 1 ORDER BY name")->fetchAll();
    $property_statuses = $pdo->query("SELECT * FROM property_status WHERE is_active = 1 ORDER BY name")->fetchAll();
    $agents = $pdo->query("SELECT id, name, email FROM users WHERE role = 'agent' AND is_active = 1 ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
    $property_types = $property_statuses = $agents = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required_fields = ['title', 'description', 'price', 'property_type_id', 'status_id', 'agent_id', 'address', 'city', 'state', 'zip_code'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Field '$field' is required.");
            }
        }
        
        // Validate price
        if (!is_numeric($_POST['price']) || $_POST['price'] <= 0) {
            throw new Exception("Price must be a positive number.");
        }
        
        // Insert property
        $stmt = $pdo->prepare("
            INSERT INTO properties (
                title, description, short_description, price, original_price, property_type_id, 
                status_id, agent_id, address, city, state, zip_code, country, 
                bedrooms, bathrooms, square_feet, lot_size, year_built, garage_spaces, 
                parking_spaces, is_featured, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
            )
        ");
        
        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['short_description'] ?? '',
            $_POST['price'],
            $_POST['original_price'] ?: $_POST['price'],
            $_POST['property_type_id'],
            $_POST['status_id'],
            $_POST['agent_id'],
            $_POST['address'],
            $_POST['city'],
            $_POST['state'],
            $_POST['zip_code'],
            $_POST['country'] ?? 'USA',
            $_POST['bedrooms'] ?: null,
            $_POST['bathrooms'] ?: null,
            $_POST['square_feet'] ?: null,
            $_POST['lot_size'] ?: null,
            $_POST['year_built'] ?: null,
            $_POST['garage_spaces'] ?: null,
            $_POST['parking_spaces'] ?: null,
            isset($_POST['is_featured']) ? 1 : 0
        ]);
        
        $property_id = $pdo->lastInsertId();
        
        // Handle image uploads
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = '../uploads/properties/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                    $filename = uniqid() . '_' . $_FILES['images']['name'][$key];
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($tmp_name, $filepath)) {
                        $is_main = ($key === 0) ? 1 : 0; // First image is main
                        
                        $stmt = $pdo->prepare("
                            INSERT INTO property_images (property_id, image_path, image_name, is_main, alt_text)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $property_id,
                            'uploads/properties/' . $filename,
                            $_FILES['images']['name'][$key],
                            $is_main,
                            $_POST['title'] . ' - Image ' . ($key + 1)
                        ]);
                    }
                }
            }
        }
        
        $message = 'Property added successfully!';
        
        // Clear form data
        $_POST = [];
        
    } catch (Exception $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Property - Admin Dashboard</title>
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
        
        .btn-outline {
            background: transparent;
            color: #2196f3;
            border: 2px solid #2196f3;
        }
        
        .btn-outline:hover {
            background: #2196f3;
            color: white;
        }
        
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .form-container h3 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.5rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2196f3;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group[style*="grid-column: 1 / -1"] {
            grid-column: 1 / -1;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        .image-upload {
            border: 2px dashed #e1e5e9;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            transition: border-color 0.3s ease;
        }
        
        .image-upload:hover {
            border-color: #2196f3;
        }
        
        .image-upload input[type="file"] {
            display: none;
        }
        
        .image-upload label {
            cursor: pointer;
            color: #2196f3;
            font-weight: 500;
        }
        
        .image-upload i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        .form-actions {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e1e5e9;
        }
        
        .required {
            color: #dc3545;
        }
        
        @media (max-width: 768px) {
            .form-grid {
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
            <h1>Add New Property</h1>
            <p>Create a new property listing</p>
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
            <h2>Property Information</h2>
            <a href="properties.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Properties
            </a>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <!-- Basic Information -->
            <div class="form-container">
                <h3>Basic Information</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="title">Property Title <span class="required">*</span></label>
                        <input type="text" id="title" name="title" required 
                               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price <span class="required">*</span></label>
                        <input type="number" id="price" name="price" step="0.01" min="0" required 
                               value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="original_price">Original Price</label>
                        <input type="number" id="original_price" name="original_price" step="0.01" min="0" 
                               value="<?php echo htmlspecialchars($_POST['original_price'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="property_type_id">Property Type <span class="required">*</span></label>
                        <select id="property_type_id" name="property_type_id" required>
                            <option value="">Select Property Type</option>
                            <?php foreach ($property_types as $type): ?>
                                <option value="<?php echo $type['id']; ?>" 
                                        <?php echo ($_POST['property_type_id'] ?? '') == $type['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status_id">Status <span class="required">*</span></label>
                        <select id="status_id" name="status_id" required>
                            <option value="">Select Status</option>
                            <?php foreach ($property_statuses as $status): ?>
                                <option value="<?php echo $status['id']; ?>" 
                                        <?php echo ($_POST['status_id'] ?? '') == $status['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($status['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="agent_id">Agent <span class="required">*</span></label>
                        <select id="agent_id" name="agent_id" required>
                            <option value="">Select Agent</option>
                            <?php foreach ($agents as $agent): ?>
                                <option value="<?php echo $agent['id']; ?>" 
                                        <?php echo ($_POST['agent_id'] ?? '') == $agent['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($agent['name'] . ' (' . $agent['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="short_description">Short Description</label>
                    <textarea id="short_description" name="short_description" rows="3" 
                              placeholder="Brief description for property cards..."><?php echo htmlspecialchars($_POST['short_description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="description">Full Description <span class="required">*</span></label>
                    <textarea id="description" name="description" rows="6" required 
                              placeholder="Detailed property description..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Location Information -->
            <div class="form-container">
                <h3>Location Information</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="address">Address <span class="required">*</span></label>
                        <input type="text" id="address" name="address" required 
                               value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="city">City <span class="required">*</span></label>
                        <input type="text" id="city" name="city" required 
                               value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="state">State <span class="required">*</span></label>
                        <input type="text" id="state" name="state" required 
                               value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="zip_code">ZIP Code <span class="required">*</span></label>
                        <input type="text" id="zip_code" name="zip_code" required 
                               value="<?php echo htmlspecialchars($_POST['zip_code'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="country">Country</label>
                        <input type="text" id="country" name="country" 
                               value="<?php echo htmlspecialchars($_POST['country'] ?? 'USA'); ?>">
                    </div>
                </div>
            </div>

            <!-- Property Details -->
            <div class="form-container">
                <h3>Property Details</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="bedrooms">Bedrooms</label>
                        <input type="number" id="bedrooms" name="bedrooms" min="0" 
                               value="<?php echo htmlspecialchars($_POST['bedrooms'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="bathrooms">Bathrooms</label>
                        <input type="number" id="bathrooms" name="bathrooms" min="0" step="0.5" 
                               value="<?php echo htmlspecialchars($_POST['bathrooms'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="square_feet">Square Feet</label>
                        <input type="number" id="square_feet" name="square_feet" min="0" 
                               value="<?php echo htmlspecialchars($_POST['square_feet'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="lot_size">Lot Size (acres)</label>
                        <input type="number" id="lot_size" name="lot_size" min="0" step="0.01" 
                               value="<?php echo htmlspecialchars($_POST['lot_size'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="year_built">Year Built</label>
                        <input type="number" id="year_built" name="year_built" min="1800" max="<?php echo date('Y'); ?>" 
                               value="<?php echo htmlspecialchars($_POST['year_built'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="garage_spaces">Garage Spaces</label>
                        <input type="number" id="garage_spaces" name="garage_spaces" min="0" 
                               value="<?php echo htmlspecialchars($_POST['garage_spaces'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="parking_spaces">Parking Spaces</label>
                        <input type="number" id="parking_spaces" name="parking_spaces" min="0" 
                               value="<?php echo htmlspecialchars($_POST['parking_spaces'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="is_featured" name="is_featured" 
                               <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>>
                        <label for="is_featured">Feature this property</label>
                    </div>
                </div>
            </div>

            <!-- Images -->
            <div class="form-container">
                <h3>Property Images</h3>
                <div class="image-upload">
                    <input type="file" id="images" name="images[]" multiple accept="image/*">
                    <label for="images">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to select images or drag and drop</p>
                        <p><small>First image will be the main image. Supports: JPG, PNG, GIF</small></p>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Property
                </button>
                <a href="properties.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </section>

    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
        // File upload preview
        document.getElementById('images').addEventListener('change', function(e) {
            const files = e.target.files;
            const uploadDiv = document.querySelector('.image-upload');
            
            if (files.length > 0) {
                uploadDiv.innerHTML = '<p><strong>Selected Images:</strong></p>';
                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    const isMain = i === 0 ? ' (Main)' : '';
                    uploadDiv.innerHTML += `<p>${file.name}${isMain}</p>`;
                }
                uploadDiv.innerHTML += '<p><small>First image will be the main image</small></p>';
            }
        });
    </script>
</body>
</html>
