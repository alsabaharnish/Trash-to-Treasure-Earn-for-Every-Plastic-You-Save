<?php
session_start();
include('db.php');  // Include database connection

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['reward_id'];

// Get the product details
$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$productResult = $stmt->get_result();
$product = $productResult->fetch_assoc();

if ($product && $product['available_stock'] > 0) {
    // Check if the user has enough points to redeem the product
    $userQuery = $conn->prepare("SELECT total_points FROM users WHERE user_id = ?");
    $userQuery->bind_param("i", $user_id);
    $userQuery->execute();
    $userResult = $userQuery->get_result();
    $user = $userResult->fetch_assoc();

    if ($user['total_points'] >= $product['price_in_points']) {
        // Deduct points and update product stock
        $new_points = $user['total_points'] - $product['price_in_points'];
        $new_stock = $product['available_stock'] - 1;

        // Update user's points
        $updatePoints = $conn->prepare("UPDATE users SET total_points = ? WHERE user_id = ?");
        $updatePoints->bind_param("ii", $new_points, $user_id);
        $updatePoints->execute();

        // Update product stock
        $updateStock = $conn->prepare("UPDATE products SET available_stock = ? WHERE product_id = ?");
        $updateStock->bind_param("ii", $new_stock, $product_id);
        $updateStock->execute();

        // Record the redemption
        $insertRedemption = $conn->prepare("INSERT INTO reward_redemption (user_id, product_id) VALUES (?, ?)");
        $insertRedemption->bind_param("ii", $user_id, $product_id);
        $insertRedemption->execute();

        header("Location: dashboard.php?redeem_success=true");
    } else {
        header("Location: dashboard.php?redeem_error=true");
    }
}

$stmt->close();
?>
