<?php
require_once 'db.php';

// This script will add demo users to your database
// Run this file once to populate your database

try {
    $db = getDB();
    
    // Check if users already exist
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute(['admin@powerlink.com']);
    $adminExists = $stmt->fetchColumn();
    
    if (!$adminExists) {
        // Create admin user
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Admin User', 'admin@powerlink.com', $adminPassword, 'admin']);
        echo "Admin user created successfully!<br>";
    } else {
        echo "Admin user already exists.<br>";
    }
    
    // Check if regular user exists
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute(['user@powerlink.com']);
    $userExists = $stmt->fetchColumn();
    
    if (!$userExists) {
        // Create regular user
        $userPassword = password_hash('user123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Regular User', 'user@powerlink.com', $userPassword, 'user']);
        echo "Regular user created successfully!<br>";
    } else {
        echo "Regular user already exists.<br>";
    }
    
    echo "<br><strong>Setup complete! You can now login with:</strong><br>";
    echo "Admin: admin@powerlink.com / admin123<br>";
    echo "User: user@powerlink.com / user123<br>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>