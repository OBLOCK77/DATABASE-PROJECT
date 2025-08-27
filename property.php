<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Get property ID from URL
$property_id = intval($_GET['id'] ?? 0);

if (!$property_id) {
    header('Location: properties.php');
    exit();
}

// Get property details
$property = getProperty($pdo, $property_id);
if (!$property) {
    header('Location: properties.php');
    exit();
}

// Get property images
$property_images = getPropertyImages($pdo, $property_id);

// Get property amenities
try {
    $stmt = $pdo->prepare("SELECT amenity_name FROM property_amenities WHERE property_id = ? ORDER BY amenity_name");
    $stmt->execute([$property_id]);
    $amenities = $stmt->fetchAll();
} catch (PDOException $e) {
    $amenities = [];
}

// Check if property is in user's favorites
$is_favorite = false;
if (isLoggedIn()) {
    $is_favorite = isFavorite($pdo, $_SESSION['user_id'], $property_id);
}

// Handle favorite toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_favorite']) && isLoggedIn()) {
    try {
        if ($is_favorite) {
            // Remove from favorites
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND property_id = ?");
            $stmt->execute([$_SESSION['user_id'], $property_id]);
            $is_favorite = false;
        } else {
            // Add to favorites
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, property_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $property_id]);
            $is_favorite = true;
        }
    } catch (PDOException $e) {
        error_log("Favorite toggle error: " . $e->getMessage());
    }
}

// Handle inquiry submission
$inquiry_sent = false;
$inquiry_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $message = trim($_POST['message']);
    
    if (empty($name) || empty($email) || empty($message)) {
        $inquiry_error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $inquiry_error = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO inquiries (property_id, user_id, name, email, phone, message) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$property_id, $_SESSION['user_id'] ?? null, $name, $email, $phone, $message]);
            $inquiry_sent = true;
            
            // Clear form data
            $_POST = array();
        } catch (PDOException $e) {
            error_log("Inquiry submission error: " . $e->getMessage());
            $inquiry_error = 'An error occurred. Please try again.';
        }
    }
}

// Record property view
try {
    $stmt = $pdo->prepare("INSERT INTO property_views (property_id, user_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
    $stmt->execute([$property_id, $_SESSION['user_id'] ?? null, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
} catch (PDOException $e) {
    error_log("Property view recording error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - RealEstate</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .property-header {
            background-color: white;
            padding: 2rem 0;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .property-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .property-title h1 {
            margin: 0;
            color: #333;
        }
        
        .property-meta {
            display: flex;
            gap: 2rem;
            color: #666;
            font-size: 1.1rem;
        }
        
        .property-price {
            font-size: 2rem;
            font-weight: 700;
            color: #007bff;
        }
        
        .favorite-btn {
            background-color: <?php echo $is_favorite ? '#dc3545' : '#6c757d'; ?>;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .favorite-btn:hover {
            background-color: <?php echo $is_favorite ? '#c82333' : '#5a6268'; ?>;
            transform: translateY(-2px);
        }
        
        .property-content {
            padding: 3rem 0;
        }
        
        .property-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 3rem;
        }
        
        .property-main {
            background-color: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .property-sidebar {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .image-gallery {
            position: relative;
            height: 400px;
            overflow: hidden;
        }
        
        .main-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .image-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background-color: rgba(0,0,0,0.7);
            color: white;
            border: none;
            padding: 1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .image-nav:hover {
            background-color: rgba(0,0,0,0.9);
        }
        
        .image-nav.prev {
            left: 1rem;
        }
        
        .image-nav.next {
            right: 1rem;
        }
        
        .image-thumbnails {
            display: flex;
            gap: 0.5rem;
            padding: 1rem;
            overflow-x: auto;
        }
        
        .image-thumbnail {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            cursor: pointer;
            transition: opacity 0.3s ease;
            border: 2px solid transparent;
        }
        
        .image-thumbnail:hover,
        .image-thumbnail.active {
            opacity: 0.8;
            border-color: #007bff;
        }
        
        .property-details {
            padding: 2rem;
        }
        
        .property-description {
            margin-bottom: 2rem;
            line-height: 1.8;
            color: #555;
        }
        
        .property-specs {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .spec-item {
            text-align: center;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 6px;
        }
        
        .spec-item i {
            font-size: 1.5rem;
            color: #007bff;
            margin-bottom: 0.5rem;
        }
        
        .spec-item .spec-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
        }
        
        .spec-item .spec-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .amenities-section {
            margin-bottom: 2rem;
        }
        
        .amenities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0.5rem;
        }
        
        .amenity-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background-color: #f8f9fa;
            border-radius: 6px;
        }
        
        .amenity-item i {
            color: #28a745;
        }
        
        .contact-form {
            background-color: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .contact-form h3 {
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .submit-btn {
            width: 100%;
            background-color: #28a745;
            color: white;
            padding: 1rem;
            border: none;
            border-radius: 6px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .submit-btn:hover {
            background-color: #218838;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .agent-info {
            background-color: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .agent-info h3 {
            margin-bottom: 1rem;
            color: #333;
        }
        
        .agent-info p {
            color: #666;
            margin-bottom: 1rem;
        }
        
        .agent-contact {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .agent-contact a {
            color: #007bff;
            text-decoration: none;
        }
        
        .agent-contact a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .property-grid {
                grid-template-columns: 1fr;
            }
            
            .property-title {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .property-meta {
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Property Header -->
    <section class="property-header">
        <div class="container">
            <div class="property-title">
                <h1><?php echo htmlspecialchars($property['title']); ?></h1>
                <div class="property-meta">
                    <div class="property-price">$<?php echo number_format($property['price']); ?></div>
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="toggle_favorite" class="favorite-btn">
                            <i class="fas fa-heart"></i>
                            <?php echo $is_favorite ? 'Remove from Favorites' : 'Add to Favorites'; ?>
                        </button>
                    </form>
                </div>
            </div>
            <p class="property-location">
                <i class="fas fa-map-marker-alt"></i>
                <?php echo htmlspecialchars(($property['city'] ?? '') . ', ' . ($property['state'] ?? '')); ?>
            </p>
        </div>
    </section>

    <!-- Property Content -->
    <section class="property-content">
        <div class="container">
            <div class="property-grid">
                <!-- Main Property Content -->
                <div class="property-main">
                    <!-- Image Gallery -->
                    <div class="image-gallery">
                        <?php if (!empty($property_images)): ?>
                            <img src="<?php echo htmlspecialchars($property_images[0]['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($property['title']); ?>" 
                                 class="main-image" id="mainImage">
                            
                            <?php if (count($property_images) > 1): ?>
                                <button class="image-nav prev" onclick="changeImage(-1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button class="image-nav next" onclick="changeImage(1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <img src="assets/images/placeholder.jpg" 
                                 alt="Property Image" 
                                 class="main-image">
                        <?php endif; ?>
                    </div>
                    
                    <!-- Image Thumbnails -->
                    <?php if (count($property_images) > 1): ?>
                        <div class="image-thumbnails">
                            <?php foreach ($property_images as $index => $image): ?>
                                <img src="<?php echo htmlspecialchars($image['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($image['alt_text'] ?? $property['title']); ?>" 
                                     class="image-thumbnail <?php echo $index === 0 ? 'active' : ''; ?>"
                                     onclick="setMainImage(<?php echo $index; ?>)">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Property Details -->
                    <div class="property-details">
                        <div class="property-description">
                            <?php echo nl2br(htmlspecialchars($property['description'])); ?>
                        </div>
                        
                        <!-- Property Specifications -->
                        <div class="property-specs">
                            <?php if (!empty($property['bedrooms'])): ?>
                                <div class="spec-item">
                                    <i class="fas fa-bed"></i>
                                    <div class="spec-value"><?php echo $property['bedrooms']; ?></div>
                                    <div class="spec-label">Bedrooms</div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($property['bathrooms'])): ?>
                                <div class="spec-item">
                                    <i class="fas fa-bath"></i>
                                    <div class="spec-value"><?php echo $property['bathrooms']; ?></div>
                                    <div class="spec-label">Bathrooms</div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($property['square_feet'])): ?>
                                <div class="spec-item">
                                    <i class="fas fa-ruler-combined"></i>
                                    <div class="spec-value"><?php echo number_format($property['square_feet']); ?></div>
                                    <div class="spec-label">Square Feet</div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($property['year_built'])): ?>
                                <div class="spec-item">
                                    <i class="fas fa-calendar"></i>
                                    <div class="spec-value"><?php echo $property['year_built']; ?></div>
                                    <div class="spec-label">Year Built</div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Amenities -->
                        <?php if (!empty($amenities)): ?>
                            <div class="amenities-section">
                                <h3>Amenities</h3>
                                <div class="amenities-grid">
                                    <?php foreach ($amenities as $amenity): ?>
                                        <div class="amenity-item">
                                            <i class="fas fa-check"></i>
                                            <span><?php echo htmlspecialchars($amenity['amenity_name']); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="property-sidebar">
                    <!-- Contact Form -->
                    <div class="contact-form">
                        <h3>Contact Agent</h3>
                        
                        <?php if ($inquiry_sent): ?>
                            <div class="success-message">
                                Your inquiry has been sent successfully! The agent will contact you soon.
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($inquiry_error): ?>
                            <div class="error-message"><?php echo htmlspecialchars($inquiry_error); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="name">Name *</label>
                                <input type="text" id="name" name="name" 
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="message">Message *</label>
                                <textarea id="message" name="message" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                            </div>
                            
                            <button type="submit" name="send_inquiry" class="submit-btn">
                                Send Inquiry
                            </button>
                        </form>
                    </div>
                    
                    <!-- Agent Information -->
                    <?php if (!empty($property['agent_name'])): ?>
                        <div class="agent-info">
                            <h3>Listed by</h3>
                            <h4><?php echo htmlspecialchars($property['agent_name']); ?></h4>
                            <?php if (!empty($property['agent_email'])): ?>
                                <div class="agent-contact">
                                    <a href="mailto:<?php echo htmlspecialchars($property['agent_email']); ?>">
                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($property['agent_email']); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Image gallery functionality
        let currentImageIndex = 0;
        const images = <?php echo json_encode($property_images); ?>;
        
        function changeImage(direction) {
            if (images.length <= 1) return;
            
            currentImageIndex = (currentImageIndex + direction + images.length) % images.length;
            updateMainImage();
        }
        
        function setMainImage(index) {
            currentImageIndex = index;
            updateMainImage();
        }
        
        function updateMainImage() {
            if (images.length > 0) {
                const mainImage = document.getElementById('mainImage');
                const thumbnails = document.querySelectorAll('.image-thumbnail');
                
                mainImage.src = images[currentImageIndex].image_path;
                mainImage.alt = images[currentImageIndex].alt_text || '<?php echo addslashes($property['title']); ?>';
                
                // Update active thumbnail
                thumbnails.forEach((thumb, index) => {
                    thumb.classList.toggle('active', index === currentImageIndex);
                });
            }
        }
    </script>
</body>
</html>
