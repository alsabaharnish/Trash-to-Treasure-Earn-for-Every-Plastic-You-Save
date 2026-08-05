<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Generate a password hash for the admin
$admin_password = 'shoppass'; // Plain password for admin
$hashed_password = password_hash($admin_password, PASSWORD_DEFAULT); // Generate hashed password

// Output the hashed password
echo "The hashed password is: " . $hashed_password;
?>
