<?php
// Include database connection
include('db.php');
session_start(); // Start session to check the login status

// Ensure the user is logged in as a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id']; // Get the user ID from the session
$wishlist_id = $_POST['wishlist_id']; // Get the wishlist item ID

// Query to fetch the product from the wishlist
$wishlist_query = "SELECT w.wishlist_id, p.product_name, p.product_price, p.available_stock, p.product_id
                   FROM wishlist w
                   JOIN products p ON w.product_id = p.product_id
                   WHERE w.wishlist_id = ? AND w.user_id = ?";
$wishlist_stmt = $conn->prepare($wishlist_query);
$wishlist_stmt->bind_param("ii", $wishlist_id, $user_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result();

// If the product exists in the wishlist, proceed
if ($wishlist_result->num_rows > 0) {
    $product = $wishlist_result->fetch_assoc();
    $product_name = $product['product_name'];
    $product_price = $product['product_price'];
    $available_stock = $product['available_stock'];
    $product_id = $product['product_id'];

    // Get the user's current total points
    $stmt = $conn->prepare("SELECT total_points FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $total_points = $user['total_points'];

    // Check if the customer has enough points to purchase the product
    if ($total_points >= $product_price && $available_stock > 0) {
        // Update the available stock after the purchase
        $new_stock = $available_stock - 1;  // Decrease the stock by 1
        $update_product_query = $conn->prepare("UPDATE products SET available_stock = ? WHERE product_id = ?");
        $update_product_query->bind_param("ii", $new_stock, $product_id);
        $update_product_query->execute();

        // Deduct points from the customer after the purchase
        $new_points = $total_points - $product_price;
        $deduct_points_query = $conn->prepare("UPDATE users SET total_points = ? WHERE user_id = ?");
        $deduct_points_query->bind_param("ii", $new_points, $user_id);
        $deduct_points_query->execute();

        // Insert the purchase into the product_purchases table
        $purchase_date = date('Y-m-d H:i:s');
        $insert_purchase_query = $conn->prepare("INSERT INTO product_purchases (user_id, product_id, product_price, purchase_date) VALUES (?, ?, ?, ?)");
        $insert_purchase_query->bind_param("iiis", $user_id, $product_id, $product_price, $purchase_date);
        $insert_purchase_query->execute();

        // Remove the product from the wishlist
        $remove_from_wishlist_query = $conn->prepare("DELETE FROM wishlist WHERE wishlist_id = ?");
        $remove_from_wishlist_query->bind_param("i", $wishlist_id);
        $remove_from_wishlist_query->execute();

        $_SESSION['message'] = "Purchase successful! You bought: " . $product_name;
    } else {
        $_SESSION['message'] = "Not enough points or product out of stock!";
    }
} else {
    $_SESSION['message'] = "Product not found in your wishlist.";
}

// Redirect the user back to the dashboard with the message
header("Location: dashboard.php");
exit();

$wishlist_stmt->close();
$stmt->close();
?>
