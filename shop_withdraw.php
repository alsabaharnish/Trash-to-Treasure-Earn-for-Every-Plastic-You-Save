<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Check if the shop ID is passed in the URL
if (isset($_GET['id'])) {
    $shop_id = $_GET['id'];

    // Prepare the query to withdraw the shop approval (set shop_approved to 0)
    $update_query = $conn->prepare("UPDATE shops SET shop_approved = 0 WHERE shop_user_id = ?");
    $update_query->bind_param("i", $shop_id);

    // Execute the update
    if ($update_query->execute()) {
        $_SESSION['message'] = "Shop approval withdrawn successfully!";
    } else {
        $_SESSION['message'] = "Error withdrawing shop approval.";
    }

    // Redirect back to the admin dashboard
    header('Location: admin_dashboard.php');
    exit();
} else {
    $_SESSION['message'] = "Invalid shop ID.";
    header('Location: admin_dashboard.php');
    exit();
}
?>
