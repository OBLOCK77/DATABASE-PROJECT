<?php
/**
 * Password Hash Generator
 * Use this to generate a new password hash for testing
 */

$password = 'password';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h1>Password Hash Generator</h1>";
echo "<p><strong>Password:</strong> $password</p>";
echo "<p><strong>Hash:</strong> $hash</p>";

// Test verification
if (password_verify($password, $hash)) {
    echo "<p style='color: green;'>✓ Hash verification successful!</p>";
} else {
    echo "<p style='color: red;'>✗ Hash verification failed!</p>";
}

// Test with the hash from our schema
$schema_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
if (password_verify($password, $schema_hash)) {
    echo "<p style='color: green;'>✓ Schema hash verification successful!</p>";
} else {
    echo "<p style='color: red;'>✗ Schema hash verification failed!</p>";
}

echo "<hr>";
echo "<h2>SQL Update Commands</h2>";
echo "<p>If you need to update existing users with new hashes, use these commands:</p>";
echo "<pre>";
echo "-- Update admin user\n";
echo "UPDATE users SET password_hash = '" . $hash . "' WHERE email = 'admin@realestate.com';\n\n";
echo "-- Update agent user\n";
echo "UPDATE users SET password_hash = '" . $hash . "' WHERE email = 'john@realestate.com';\n\n";
echo "-- Update buyer user\n";
echo "UPDATE users SET password_hash = '" . $hash . "' WHERE email = 'mike@example.com';\n";
echo "</pre>";
?>
