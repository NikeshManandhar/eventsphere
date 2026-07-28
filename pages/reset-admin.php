<?php
require_once 'includes/db_connect.php';

$newPassword = password_hash('admin123', PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password=? WHERE email=?");

$email = "admin@eventsphere.com";

$stmt->bind_param("ss", $newPassword, $email);

if ($stmt->execute()) {
    echo "Admin password reset successfully.";
} else {
    echo "Failed to reset password.";
}