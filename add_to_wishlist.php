<?php
// Include database connection
include('db.php');
session_start();

// Ensure the user is logged in as a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Make sure product_id exists
if (!isset($_POST['product_id']) || empty($_POST['product_id'])) {
    $_SESSION['message'] = "Invalid product.";
    $_SESSION['message_type'] = "error";
    header("Location: dashboard.php");
    exit();
}

$product_id = (int)$_POST['product_id'];

// ✅ Get product name (for message)
$name_stmt = $conn->prepare("SELECT product_name FROM products WHERE product_id = ?");
$name_stmt->bind_param("i", $product_id);
$name_stmt->execute();
$name_res = $name_stmt->get_result();
$product_row = $name_res->fetch_assoc();
$name_stmt->close();

$product_name = $product_row ? $product_row['product_name'] : "This product";

// Check if product already exists in the wishlist
$check_query = $conn->prepare("SELECT wishlist_id FROM wishlist WHERE user_id = ? AND product_id = ?");
$check_query->bind_param("ii", $user_id, $product_id);
$check_query->execute();
$check_result = $check_query->get_result();

if ($check_result->num_rows == 0) {
    // Add product to the wishlist
    $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $product_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = $product_name . " is added to your wishlist successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error adding to wishlist: " . $stmt->error;
        $_SESSION['message_type'] = "error";
    }
    $stmt->close();

} else {
    $_SESSION['message'] = $product_name . " is already in your wishlist.";
    $_SESSION['message_type'] = "error";
}

$check_query->close();

// Redirect back to dashboard
header("Location: dashboard.php");
exit();
?>
