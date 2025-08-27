<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit();
}

$success_message = '';
$error_message = '';

try {
    // Get admin user info
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'admin'");
    $stmt->execute([$_SESSION['user_id']]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        header('Location: ../login.php');
        exit();
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($name) || empty($email)) {
            $error_message = "Name and email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } elseif ($new_password && $new_password !== $confirm_password) {
            $error_message = "New passwords do not match.";
        } elseif ($new_password && strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters long.";
        } else {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Check if email is already taken by another user
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $_SESSION['user_id']]);
                if ($stmt->fetch()) {
                    $error_message = "Email address is already taken.";
                } else {
                    // Update basic info
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, phone = ?, bio = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $email, $phone, $bio, $_SESSION['user_id']]);
                    
                    // Update password if provided
                    if ($new_password) {
                        if (empty($current_password)) {
                            $error_message = "Current password is required to change password.";
                        } elseif (!password_verify($current_password, $admin['password_hash'])) {
                            $error_message = "Current password is incorrect.";
                        } else {
                            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                            $stmt->execute([$password_hash, $_SESSION['user_id']]);
                        }
                    }
                    
                    if (empty($error_message)) {
                        $pdo->commit();
                        $success_message = "Profile updated successfully!";
                        
                        // Refresh admin data
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'admin'");
                        $stmt->execute([$_SESSION['user_id']]);
                        $admin = $stmt->fetch();
                        
                        // Update session
                        $_SESSION['user_name'] = $admin['name'];
                        $_SESSION['user_email'] = $admin['email'];
                    } else {
                        $pdo->rollBack();
                    }
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $admin = null; // Initialize admin variable to prevent undefined errors
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - RealEstate</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="hero">
        <div class="hero-content">
            <h1>Admin Profile</h1>
            <p>Manage your account settings and information</p>
        </div>
    </div>
    
    <div class="container">
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <?php if (!$admin): ?>
            <div class="alert alert-danger">Unable to load admin profile data. Please try again.</div>
        <?php else: ?>
        
        <div class="profile-container">
            <!-- Profile Info -->
            <div class="profile-section">
                <h2>Profile Information</h2>
                <div class="profile-info">
                    <div class="info-item">
                        <label>Username:</label>
                        <span><?php echo htmlspecialchars($admin['username']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Role:</label>
                        <span class="role-badge role-admin"><?php echo ucfirst($admin['role']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Member Since:</label>
                        <span><?php echo isset($admin['created_at']) ? date('F j, Y', strtotime($admin['created_at'])) : 'N/A'; ?></span>
                    </div>
                    <div class="info-item">
                        <label>Last Updated:</label>
                        <span><?php echo isset($admin['updated_at']) ? date('F j, Y', strtotime($admin['updated_at'])) : 'N/A'; ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Edit Profile Form -->
            <div class="profile-section">
                <h2>Edit Profile</h2>
                <form method="POST" class="profile-form">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($admin['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($admin['email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" rows="4"><?php echo htmlspecialchars($admin['bio'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
            
            <!-- Change Password -->
            <div class="profile-section">
                <h2>Change Password</h2>
                <form method="POST" class="password-form">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" minlength="6">
                        <small>Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" minlength="6">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>
    
    <?php endif; // Close the admin data check ?>
    
    <?php include '../includes/footer.php'; ?>
    
    <style>
    .profile-container {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .profile-section {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        padding: 2rem;
        margin-bottom: 2rem;
    }
    
    .profile-section h2 {
        margin-bottom: 1.5rem;
        color: #333;
        border-bottom: 2px solid #007bff;
        padding-bottom: 0.5rem;
    }
    
    .profile-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
    }
    
    .info-item {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .info-item label {
        font-weight: 600;
        color: #666;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .info-item span {
        color: #333;
        font-size: 1.1rem;
    }
    
    .role-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        color: white;
    }
    
    .role-admin {
        background-color: #dc3545;
    }
    
    .profile-form,
    .password-form {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    .form-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .form-group label {
        font-weight: 600;
        color: #333;
    }
    
    .form-group input,
    .form-group textarea {
        padding: 0.75rem;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-size: 1rem;
        transition: border-color 0.3s ease;
    }
    
    .form-group input:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #007bff;
    }
    
    .form-group small {
        color: #666;
        font-size: 0.9rem;
    }
    
    .profile-form .btn,
    .password-form .btn {
        align-self: flex-start;
        min-width: 150px;
    }
    
    @media (max-width: 768px) {
        .profile-section {
            padding: 1.5rem;
        }
        
        .profile-info {
            grid-template-columns: 1fr;
        }
        
        .profile-form .btn,
        .password-form .btn {
            align-self: stretch;
        }
    }
    </style>
</body>
</html>
