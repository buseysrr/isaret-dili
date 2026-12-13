<?php
require_once 'config.php';

$username = 'admin';
$password = '123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$email = 'admin@example.com';
$name = 'Sistem Yöneticisi';
$role = 'admin';

// Check if user exists
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user) {
    $stmt = $conn->prepare("UPDATE users SET password = ?, role = ? WHERE username = ?");
    if($stmt->execute([$hash, $role, $username])) {
        echo "Password reset successfully for existing admin: $username\n";
    } else {
        echo "Error resetting password.\n";
    }
} else {
    $stmt = $conn->prepare("INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
    if($stmt->execute([$name, $username, $email, $hash, $role])) {
        echo "Admin user created successfully!\nUsername: $username\nPassword: $password\n";
    } else {
        echo "Error creating admin user.\n";
    }
}
?>
