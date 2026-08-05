<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Check if the shop ID is provided in the URL
if (isset($_GET['id'])) {
    $shop_id = $_GET['id']; // Get the shop ID from the URL

    // Begin the transaction
    $conn->begin_transaction();
    
    try {
        // Delete shop record from the shops table
        $delete_shop_query = $conn->prepare("DELETE FROM shops WHERE shop_user_id = ?");
        $delete_shop_query->bind_param("i", $shop_id);
        $delete_shop_query->execute();

        // Delete the associated user from the users table
        $delete_user_query = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $delete_user_query->bind_param("i", $shop_id);
        $delete_user_query->execute();

        // Commit the transaction
        $conn->commit();

        $_SESSION['message'] = "Shop has been rejected and deleted successfully.";
        $_SESSION['message_type'] = "success";
    } catch (Exception $e) {
        // Rollback the transaction in case of an error
        $conn->rollback();
        $_SESSION['message'] = "Error deleting shop: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
} else {
    $_SESSION['message'] = "Shop ID not provided.";
    $_SESSION['message_type'] = "error";
}

// Redirect back to the admin dashboard
header('Location: admin_dashboard.php');
exit();
