<?php
// Helper functions for the real estate website

/**
 * Get featured properties for the homepage
 */
function getFeaturedProperties($pdo, $limit = 6) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   COALESCE((SELECT image_path FROM property_images WHERE property_id = p.id LIMIT 1), 'assets/images/placeholder.jpg') as main_image
            FROM properties p 
            WHERE p.featured = 1 
            ORDER BY p.created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting featured properties: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all properties with pagination
 */
function getProperties($pdo, $page = 1, $per_page = 12, $filters = []) {
    try {
        $where_conditions = [];
        $params = [];
        
        if (!empty($filters['location'])) {
            $where_conditions[] = "p.location LIKE ?";
            $params[] = "%" . $filters['location'] . "%";
        }
        
        if (!empty($filters['type'])) {
            $where_conditions[] = "p.type = ?";
            $params[] = $filters['type'];
        }
        
        if (!empty($filters['price_range'])) {
            $price_range = explode('-', $filters['price_range']);
            if (count($price_range) == 2) {
                $where_conditions[] = "p.price BETWEEN ? AND ?";
                $params[] = $price_range[0];
                $params[] = $price_range[1];
            } elseif ($filters['price_range'] == '600000+') {
                $where_conditions[] = "p.price >= ?";
                $params[] = 600000;
            }
        }
        
        $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
        
        // Get total count
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM properties p $where_clause");
        $count_stmt->execute($params);
        $total = $count_stmt->fetchColumn();
        
        // Get properties for current page
        $offset = ($page - 1) * $per_page;
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   COALESCE((SELECT image_path FROM property_images WHERE property_id = p.id LIMIT 1), 'assets/images/placeholder.jpg') as main_image,
                   u.name as agent_name
            FROM properties p 
            LEFT JOIN users u ON p.agent_id = u.id 
            $where_clause
            ORDER BY p.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        
        $params[] = $per_page;
        $params[] = $offset;
        $stmt->execute($params);
        $properties = $stmt->fetchAll();
        
        return [
            'properties' => $properties,
            'total' => $total,
            'pages' => ceil($total / $per_page),
            'current_page' => $page
        ];
    } catch (PDOException $e) {
        error_log("Error getting properties: " . $e->getMessage());
        return ['properties' => [], 'total' => 0, 'pages' => 0, 'current_page' => $page];
    }
}

/**
 * Get single property by ID
 */
function getProperty($pdo, $id) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, u.name as agent_name, u.email as agent_email,
                   pt.type_name, ps.status_name, ps.status_color
            FROM properties p 
            LEFT JOIN users u ON p.agent_id = u.id 
            LEFT JOIN property_types pt ON p.property_type_id = pt.id
            LEFT JOIN property_status ps ON p.status_id = ps.id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting property: " . $e->getMessage());
        return false;
    }
}

/**
 * Get property images
 */
function getPropertyImages($pdo, $property_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY id");
        $stmt->execute([$property_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting property images: " . $e->getMessage());
        return [];
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Get current user data
 */
function getCurrentUser($pdo) {
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting current user: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if property is in user's favorites
 */
function isFavorite($pdo, $user_id, $property_id) {
    try {
        $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND property_id = ?");
        $stmt->execute([$user_id, $property_id]);
        return $stmt->fetch() ? true : false;
    } catch (PDOException $e) {
        error_log("Error checking favorite: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user favorites
 */
function getUserFavorites($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, f.id as favorite_id,
                   COALESCE((SELECT image_path FROM property_images WHERE property_id = p.id LIMIT 1), 'assets/images/placeholder.jpg') as main_image
            FROM favorites f 
            JOIN properties p ON f.property_id = p.id 
            WHERE f.user_id = ?
            ORDER BY f.created_at DESC
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting user favorites: " . $e->getMessage());
        return [];
    }
}

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length));
}

/**
 * Upload image
 */
function uploadImage($file, $target_dir = 'uploads/') {
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return false;
    }
    
    $filename = uniqid() . '.' . $file_extension;
    $target_path = $target_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $target_path;
    }
    
    return false;
}
?>
