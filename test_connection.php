<?php
/**
 * Database Connection Test Script
 * Use this to verify your database setup is working correctly
 */

// Database configuration
$host = 'localhost';
$dbname = 'real_estate';
$username = 'root';
$password = '';

echo "<h1>Real Estate Database Connection Test</h1>";

try {
    // Test connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Test basic queries
    echo "<h2>Database Verification</h2>";
    
    // Check tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Tables Found:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    // Check user count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $userCount = $stmt->fetch()['count'];
    echo "<p><strong>Users:</strong> $userCount</p>";
    
    // Check property count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM properties");
    $propertyCount = $stmt->fetch()['count'];
    echo "<p><strong>Properties:</strong> $propertyCount</p>";
    
    // Check sample users
    echo "<h3>Sample Users:</h3>";
    $stmt = $pdo->query("SELECT username, email, role FROM users LIMIT 5");
    $users = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Username</th><th>Email</th><th>Role</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . htmlspecialchars($user['role']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check sample properties
    echo "<h3>Sample Properties:</h3>";
    $stmt = $pdo->query("SELECT title, price, bedrooms, bathrooms FROM properties LIMIT 5");
    $properties = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Title</th><th>Price</th><th>Bedrooms</th><th>Bathrooms</th></tr>";
    foreach ($properties as $property) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($property['title']) . "</td>";
        echo "<td>$" . number_format($property['price']) . "</td>";
        echo "<td>" . $property['bedrooms'] . "</td>";
        echo "<td>" . $property['bathrooms'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>✅ Database setup is complete and working!</h2>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li>Access your website at <a href='../index.php'>index.php</a></li>";
    echo "<li>Log in with the default accounts (see database/README.md)</li>";
    echo "<li>Start managing properties and users</li>";
    echo "</ul>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Connection failed: " . $e->getMessage() . "</p>";
    
    echo "<h2>🔧 Troubleshooting Steps:</h2>";
    echo "<ol>";
    echo "<li>Make sure XAMPP is running (Apache and MySQL services)</li>";
    echo "<li>Verify the database 'real_estate' exists in phpMyAdmin</li>";
    echo "<li>Check that the schema.sql file was imported correctly</li>";
    echo "<li>Verify database credentials in config/database.php</li>";
    echo "</ol>";
    
    echo "<p><a href='setup_database.bat'>Run Setup Script</a> | <a href='README.md'>View Setup Instructions</a></p>";
}
?>
