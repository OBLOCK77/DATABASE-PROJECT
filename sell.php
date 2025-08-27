<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $location = trim($_POST['location']);
    $address = trim($_POST['address']);
    $type = $_POST['type'];
    $status = $_POST['status'];
    $bedrooms = intval($_POST['bedrooms']);
    $bathrooms = intval($_POST['bathrooms']);
    $sqft = intval($_POST['sqft']);
    $year_built = intval($_POST['year_built']);
    
    // Validation
    if (empty($title) || empty($description) || empty($price) || empty($location)) {
        $error = 'Please fill in all required fields.';
    } elseif ($price <= 0) {
        $error = 'Price must be greater than 0.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO properties (title, description, price, location, address, type, status, 
                                     bedrooms, bathrooms, sqft, year_built, agent_id, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([$title, $description, $price, $location, $address, $type, $status,
                           $bedrooms, $bathrooms, $sqft, $year_built, $_SESSION['user_id']]);
            
            $property_id = $pdo->lastInsertId();
            
            // Handle image upload
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $upload_dir = 'uploads/';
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
                                INSERT INTO property_images (property_id, image_path, is_main, alt_text)
                                VALUES (?, ?, ?, ?)
                            ");
                            $stmt->execute([$property_id, $filepath, $is_main, $title . ' - Image ' . ($key + 1)]);
                        }
                    }
                }
            }
            
            $message = 'Property listed successfully!';
            
        } catch (PDOException $e) {
            $error = 'Error listing property: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sell Your Property - RealEstate</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="hero" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
        <div class="hero-content">
            <h1>Sell Your Property</h1>
            <p>List your property and reach thousands of potential buyers</p>
        </div>
    </section>

    <section class="container" style="padding: 3rem 0;">
        <?php if ($message): ?>
            <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 6px; margin-bottom: 2rem;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 6px; margin-bottom: 2rem;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="form-container" style="max-width: 800px; margin: 0 auto; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">Property Details</h2>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div class="form-group">
                        <label for="title">Property Title *</label>
                        <input type="text" id="title" name="title" required value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price *</label>
                        <input type="number" id="price" name="price" min="0" step="0.01" required value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="type">Property Type *</label>
                        <select id="type" name="type" required>
                            <option value="">Select Type</option>
                            <option value="house" <?php echo (isset($_POST['type']) && $_POST['type'] === 'house') ? 'selected' : ''; ?>>House</option>
                            <option value="apartment" <?php echo (isset($_POST['type']) && $_POST['type'] === 'apartment') ? 'selected' : ''; ?>>Apartment</option>
                            <option value="condo" <?php echo (isset($_POST['type']) && $_POST['type'] === 'condo') ? 'selected' : ''; ?>>Condo</option>
                            <option value="townhouse" <?php echo (isset($_POST['type']) && $_POST['type'] === 'townhouse') ? 'selected' : ''; ?>>Townhouse</option>
                            <option value="land" <?php echo (isset($_POST['type']) && $_POST['type'] === 'land') ? 'selected' : ''; ?>>Land</option>
                            <option value="commercial" <?php echo (isset($_POST['type']) && $_POST['type'] === 'commercial') ? 'selected' : ''; ?>>Commercial</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="for_sale" <?php echo (isset($_POST['status']) && $_POST['status'] === 'for_sale') ? 'selected' : ''; ?>>For Sale</option>
                            <option value="for_rent" <?php echo (isset($_POST['status']) && $_POST['status'] === 'for_rent') ? 'selected' : ''; ?>>For Rent</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Location *</label>
                        <input type="text" id="location" name="location" required value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="bedrooms">Bedrooms</label>
                        <input type="number" id="bedrooms" name="bedrooms" min="0" value="<?php echo isset($_POST['bedrooms']) ? htmlspecialchars($_POST['bedrooms']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="bathrooms">Bathrooms</label>
                        <input type="number" id="bathrooms" name="bathrooms" min="0" step="0.5" value="<?php echo isset($_POST['bathrooms']) ? htmlspecialchars($_POST['bathrooms']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="sqft">Square Feet</label>
                        <input type="number" id="sqft" name="sqft" min="0" value="<?php echo isset($_POST['sqft']) ? htmlspecialchars($_POST['sqft']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="year_built">Year Built</label>
                        <input type="number" id="year_built" name="year_built" min="1800" max="<?php echo date('Y'); ?>" value="<?php echo isset($_POST['year_built']) ? htmlspecialchars($_POST['year_built']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="5" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="images">Property Images</label>
                    <input type="file" id="images" name="images[]" multiple accept="image/*">
                    <small>You can select multiple images. The first image will be the main image.</small>
                </div>
                
                <div class="form-actions" style="text-align: center; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">
                        <i class="fas fa-upload"></i> List Property
                    </button>
                </div>
            </form>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/main.js"></script>
</body>
</html>
