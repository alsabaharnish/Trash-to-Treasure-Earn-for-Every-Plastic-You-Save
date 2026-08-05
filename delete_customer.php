<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Check if the customer ID is passed
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];

    // Step 1: Delete any records in the wishlist table related to this customer
    $delete_wishlist_query = "DELETE FROM wishlist WHERE user_id = ?";
    $stmt = $conn->prepare($delete_wishlist_query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();

    // Step 2: Delete any records in the product_purchases table related to this customer
    $delete_purchase_query = "DELETE FROM product_purchases WHERE user_id = ?";
    $stmt = $conn->prepare($delete_purchase_query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();

    // Step 3: Delete any records in the plastic_submission table related to this customer
    $delete_submission_query = "DELETE FROM plastic_submission WHERE user_id = ?";
    $stmt = $conn->prepare($delete_submission_query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();

    // Step 4: Now delete the customer record from the users table
    $delete_customer_query = "DELETE FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($delete_customer_query);
    $stmt->bind_param("i", $customer_id);
    
    if ($stmt->execute()) {
        // Success: Redirect back to admin dashboard with success message
        $_SESSION['message'] = "Customer deleted successfully.";
        $_SESSION['message_type'] = 'success';
        header('Location: admin_dashboard.php');
        exit();
    } else {
        // Error: Something went wrong
        $_SESSION['message'] = "Error deleting customer.";
        $_SESSION['message_type'] = 'error';
        header('Location: admin_dashboard.php');
        exit();
    }
} else {
    // If the customer ID is not passed
    $_SESSION['message'] = "No customer ID provided.";
    $_SESSION['message_type'] = 'error';
    header('Location: admin_dashboard.php');
    exit();
}
?>
