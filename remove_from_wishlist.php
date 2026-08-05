<?php
// Include database connection
include('db.php');
session_start(); // Start session to check the login status

// Ensure the user is logged in as a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$wishlist_id = isset($_POST['wishlist_id']) ? (int)$_POST['wishlist_id'] : 0;

if ($wishlist_id <= 0) {
    $_SESSION['message'] = "Invalid wishlist item.";
    $_SESSION['message_type'] = "error";
    header("Location: dashboard.php");
    exit();
}

// ✅ Get product name before deleting (so we can show it in message)
$get_product_stmt = $conn->prepare("
    SELECT p.product_name
    FROM wishlist w
    JOIN products p ON w.product_id = p.product_id
    WHERE w.wishlist_id = ? AND w.user_id = ?
");
$get_product_stmt->bind_param("ii", $wishlist_id, $user_id);
$get_product_stmt->execute();
$get_result = $get_product_stmt->get_result();
$row = $get_result->fetch_assoc();
$product_name = $row ? $row['product_name'] : "Product";
$get_product_stmt->close();

// Remove the product from the wishlist
$remove_from_wishlist_query = $conn->prepare("DELETE FROM wishlist WHERE wishlist_id = ? AND user_id = ?");
$remove_from_wishlist_query->bind_param("ii", $wishlist_id, $user_id);

if ($remove_from_wishlist_query->execute()) {
    $_SESSION['message'] = $product_name . " is removed from the wishlist";
    $_SESSION['message_type'] = "success";
    header("Location: dashboard.php");
    exit();
} else {
    $_SESSION['message'] = "Error removing product from wishlist.";
    $_SESSION['message_type'] = "error";
    header("Location: dashboard.php");
    exit();
}

$remove_from_wishlist_query->close();
?>
