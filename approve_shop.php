<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Check if 'id' and 'action' are passed in the URL
if (isset($_GET['id']) && isset($_GET['action'])) {
    $shop_id = $_GET['id'];
    $action = $_GET['action'];

    // Ensure the action is either 'approve' or 'reject'
    if ($action === 'approve' || $action === 'reject') {
        // Update the shop status in the database
        $approved_status = ($action === 'approve') ? 1 : 0;
        $stmt = $conn->prepare("UPDATE shops SET shop_approved = ? WHERE shop_user_id = ?");
        $stmt->bind_param("ii", $approved_status, $shop_id);

        if ($stmt->execute()) {
            // Correctly set the success message
            $_SESSION['message'] = "Shop has been " . ($approved_status == 1 ? "approved" : "rejected") . " successfully.";
            $_SESSION['message_type'] = "success";  // Set message type
            header('Location: admin_dashboard.php');
            exit();
        } else {
            // Error handling
            $_SESSION['message'] = "Error updating shop status.";
            $_SESSION['message_type'] = "error";
            header('Location: admin_dashboard.php');
            exit();
        }
    } else {
        // If action is not approve/reject, show error
        $_SESSION['message'] = "Invalid action.";
        $_SESSION['message_type'] = "error";
        header('Location: admin_dashboard.php');
        exit();
    }
} else {
    $_SESSION['message'] = "Invalid parameters.";
    $_SESSION['message_type'] = "error";
    header('Location: admin_dashboard.php');
    exit();
}
?>
